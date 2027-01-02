<?php
// Baseline security helpers: CSRF tokens, rate limiting, the app secret and signed tokens.
// Pure functions where possible so they can be unit-tested without a web server.

// ============================================================ app secret
/** A per-install random secret (config/secret.php is generated on first use). */
function bc_app_secret(): string {
    static $secret = null;
    if ($secret !== null) return $secret;

    $env = getenv('BC_APP_SECRET');
    if ($env !== false && strlen($env) >= 32) return $secret = $env;

    $file = dirname(__DIR__) . '/config/secret.php';
    if (is_file($file)) {
        $v = include $file;
        if (is_string($v) && strlen($v) >= 32) return $secret = $v;
    }
    $new = bin2hex(random_bytes(32));
    $php = "<?php\n// Generated automatically. Keep it private; changing it logs out WebSocket clients.\nreturn '" . $new . "';\n";
    if (@file_put_contents($file, $php, LOCK_EX) !== false) {
        @chmod($file, 0640);
        return $secret = $new;
    }
    // read-only filesystem: derive a stable secret from private config values
    return $secret = hash('sha256', 'bc|' . (defined('DB_PASS') ? DB_PASS : '') . '|' . (defined('DB_NAME') ? DB_NAME : '') . '|' . __DIR__);
}

function bc_b64url_encode(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function bc_b64url_decode(string $s): string|false { return base64_decode(strtr($s, '-_', '+/'), true); }

/** Signed, expiring token (used to authenticate WebSocket connections). */
function bc_sign_token(array $payload, int $ttlSeconds, ?string $secret = null): string {
    $payload['exp'] = time() + $ttlSeconds;
    $body = bc_b64url_encode(json_encode($payload));
    $sig  = bc_b64url_encode(hash_hmac('sha256', $body, $secret ?? bc_app_secret(), true));
    return $body . '.' . $sig;
}

/** @return array|null the payload, or null if the token is forged / expired / malformed */
function bc_verify_token(string $token, ?string $secret = null): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 2) return null;
    [$body, $sig] = $parts;
    $expected = bc_b64url_encode(hash_hmac('sha256', $body, $secret ?? bc_app_secret(), true));
    if (!hash_equals($expected, $sig)) return null;
    $json = bc_b64url_decode($body);
    $data = $json === false ? null : json_decode($json, true);
    if (!is_array($data) || !isset($data['exp']) || (int)$data['exp'] < time()) return null;
    return $data;
}

// ============================================================ session <-> password binding
// Every login session remembers a fingerprint of the password hash it was created with.
// When the password changes (reset, settings, admin), older sessions stop matching.

function bc_password_signature(string $passwordHash): string {
    return hash('sha256', 'pw|' . $passwordHash);
}

/** Record the current password fingerprint in this session. */
function bc_session_bind(mysqli $conn, int $userId): void {
    $s = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
    $s->bind_param("i", $userId);
    $s->execute();
    $hash = (string)($s->get_result()->fetch_row()[0] ?? '');
    $s->close();
    $_SESSION['pw_sig'] = bc_password_signature($hash);
}

/** Log this session out if the password changed since login (or the account is gone). */
function bc_session_check(mysqli $conn): void {
    if (!isset($_SESSION['user_id'])) return;
    $uid = (int)$_SESSION['user_id'];
    $s = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
    $s->bind_param("i", $uid);
    $s->execute();
    $row = $s->get_result()->fetch_row();
    $s->close();
    if ($row && hash_equals(bc_password_signature($row[0]), (string)($_SESSION['pw_sig'] ?? ''))) return;
    unset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['pw_sig']);
}

// ============================================================ CSRF
// One random token per session. Every state-changing request (POST/PUT/PATCH/DELETE)
// must echo it back, either as the X-CSRF-Token header (added automatically to every
// fetch() by assets/js/security.js) or as a hidden "_csrf" form field (admin forms).

function bc_csrf_token(): string {
    if (session_status() !== PHP_SESSION_ACTIVE && !isset($_SESSION)) $_SESSION = [];
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Issue a fresh token (call after login / privilege change). */
function bc_csrf_rotate(): string {
    unset($_SESSION['csrf_token']);
    return bc_csrf_token();
}

function bc_csrf_submitted(): string {
    $h = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if ($h !== '') return (string)$h;
    return (string)($_POST['_csrf'] ?? '');
}

function bc_csrf_valid(?string $submitted = null): bool {
    $submitted = $submitted ?? bc_csrf_submitted();
    $expected  = $_SESSION['csrf_token'] ?? '';
    return is_string($expected) && $expected !== '' && $submitted !== '' && hash_equals($expected, $submitted);
}

function bc_is_state_changing(): bool {
    return !in_array(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), ['GET', 'HEAD', 'OPTIONS'], true);
}

function bc_wants_json(): bool {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    return strpos($script, '/api/') !== false
        || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
        || isset($_SERVER['HTTP_X_CSRF_TOKEN']);
}

/** Stop the request with 403 if a state-changing request has no valid token. */
function bc_csrf_enforce(): void {
    if (!bc_is_state_changing() || bc_csrf_valid()) return;
    http_response_code(403);
    header('X-CSRF-Error: 1');
    if (bc_wants_json()) {
        header('Content-Type: application/json');
        exit(json_encode(["success" => false, "csrf" => true,
            "message" => "Your session expired or the form is out of date. Please refresh the page and try again."]));
    }
    exit('<!doctype html><meta charset="utf-8"><title>Request blocked</title>'
       . '<p style="font-family:sans-serif">This form expired (CSRF check failed). '
       . '<a href="javascript:history.back()">Go back</a>, refresh the page and try again.</p>');
}

/** Hidden field for classic HTML forms. */
function bc_csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(bc_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/** Put inside <head> of every page: exposes the token and loads the fetch() wrapper. */
function bc_csrf_meta(string $base = ''): string {
    $v = @filemtime(dirname(__DIR__) . '/assets/js/security.js') ?: 1;
    return '<meta name="csrf-token" content="' . htmlspecialchars(bc_csrf_token(), ENT_QUOTES, 'UTF-8') . '">'
         . '<script src="' . $base . 'assets/js/security.js?v=' . $v . '"></script>';
}

// ============================================================ rate limiting
// Fixed-window counters in the rate_limits table (works on shared hosting: no Redis/APCu needed).

function bc_client_ip(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/** Short, non-reversible bucket key (keeps e-mails out of the table). */
function bc_rate_key(string $action, string ...$parts): string {
    return $action . ':' . substr(hash('sha256', implode('|', $parts)), 0, 40);
}

/**
 * Count one hit. @return array{allowed:bool, hits:int, limit:int, retry_after:int}
 */
function bc_rate_hit(mysqli $conn, string $bucket, int $limit, int $windowSeconds): array {
    // Note: MySQL evaluates the UPDATE assignments left to right, so `reset_at` in the
    // second IF still sees the OLD value. That is exactly what we want here.
    $s = $conn->prepare(
        "INSERT INTO rate_limits (bucket, hits, reset_at) VALUES (?, 1, DATE_ADD(NOW(), INTERVAL ? SECOND))
         ON DUPLICATE KEY UPDATE
            hits     = IF(reset_at <= NOW(), 1, hits + 1),
            reset_at = IF(reset_at <= NOW(), DATE_ADD(NOW(), INTERVAL ? SECOND), reset_at)"
    );
    $s->bind_param('sii', $bucket, $windowSeconds, $windowSeconds);
    $s->execute();
    $s->close();

    if (mt_rand(1, 100) === 1) $conn->query("DELETE FROM rate_limits WHERE reset_at < NOW() - INTERVAL 1 DAY");

    return bc_rate_peek($conn, $bucket, $limit);
}

/** Read a bucket without counting. A request is allowed while hits <= limit. */
function bc_rate_peek(mysqli $conn, string $bucket, int $limit): array {
    $s = $conn->prepare("SELECT hits, GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), reset_at)) AS ttl
                         FROM rate_limits WHERE bucket = ? AND reset_at > NOW()");
    $s->bind_param('s', $bucket);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    $s->close();
    $hits = $row ? (int)$row['hits'] : 0;
    return [
        'allowed'     => $hits <= $limit,
        'hits'        => $hits,
        'limit'       => $limit,
        'retry_after' => $row ? max(1, (int)$row['ttl']) : 0,
    ];
}

/** True if the bucket is already at its limit (the next hit would be refused). */
function bc_rate_exhausted(mysqli $conn, string $bucket, int $limit): array {
    $p = bc_rate_peek($conn, $bucket, $limit);
    $p['allowed'] = $p['hits'] < $limit;
    return $p;
}

function bc_rate_clear(mysqli $conn, string $bucket): void {
    $s = $conn->prepare("DELETE FROM rate_limits WHERE bucket = ?");
    $s->bind_param('s', $bucket);
    $s->execute();
    $s->close();
}

/** Send a 429 JSON answer and stop. */
function bc_rate_deny(int $retryAfter, string $what = 'requests'): void {
    http_response_code(429);
    header('Retry-After: ' . max(1, $retryAfter));
    header('Content-Type: application/json');
    $mins = (int)ceil(max(1, $retryAfter) / 60);
    exit(json_encode(["success" => false, "rateLimited" => true, "retryAfter" => $retryAfter,
        "message" => "Too many $what. Please wait about $mins minute" . ($mins === 1 ? '' : 's') . " and try again."]));
}

/**
 * Count a hit on every bucket and stop with 429 if any of them is over its limit.
 * @param array<array{0:string,1:int,2:int}> $rules [bucket, limit, windowSeconds]
 */
function bc_rate_limit_or_die(mysqli $conn, array $rules, string $what = 'requests'): void {
    $retry = 0;
    foreach ($rules as [$bucket, $limit, $window]) {
        $r = bc_rate_hit($conn, $bucket, $limit, $window);
        if (!$r['allowed']) $retry = max($retry, $r['retry_after']);
    }
    if ($retry > 0) bc_rate_deny($retry, $what);
}

/** Like bc_rate_limit_or_die() but only checks (for "count failures only" limits such as login). */
function bc_rate_check_or_die(mysqli $conn, array $rules, string $what = 'attempts'): void {
    $retry = 0;
    foreach ($rules as [$bucket, $limit]) {
        $r = bc_rate_exhausted($conn, $bucket, $limit);
        if (!$r['allowed']) $retry = max($retry, $r['retry_after']);
    }
    if ($retry > 0) bc_rate_deny($retry, $what);
}

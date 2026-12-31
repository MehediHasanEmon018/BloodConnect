<?php
// Bridge between normal PHP requests and the WebSocket server (realtime/server.php).
// PHP pushes small JSON events to the server over a localhost TCP socket; the server
// forwards them to the browsers of the given users. If the server is not running
// (e.g. on InfinityFree) everything silently falls back to HTTP polling.
require_once dirname(__DIR__) . '/config/app.php';
require_once __DIR__ . '/security.php';

/** Sign an internal event so only this app (same secret) can inject events. */
function bc_realtime_frame(array $userIds, array $payload): string {
    $body = json_encode(['users' => array_values(array_unique(array_map('intval', $userIds))), 'payload' => $payload, 'ts' => time()]);
    return json_encode(['body' => $body, 'sig' => hash_hmac('sha256', $body, bc_app_secret())]) . "\n";
}

/** Fire-and-forget push. @return bool true if the server accepted the event */
function bc_realtime_publish(array $userIds, array $payload): bool {
    if (!WS_ENABLED || !$userIds || !function_exists('fsockopen')) return false;
    $fp = @fsockopen(WS_INTERNAL_HOST, WS_INTERNAL_PORT, $errno, $errstr, 0.25);
    if (!$fp) return false;
    stream_set_timeout($fp, 0, 250000);
    $ok = @fwrite($fp, bc_realtime_frame($userIds, $payload)) !== false;
    fclose($fp);
    return $ok;
}

/** Is the WebSocket server up? (cheap localhost probe) */
function bc_realtime_available(): bool {
    if (!WS_ENABLED || !function_exists('fsockopen')) return false;
    $fp = @fsockopen(WS_INTERNAL_HOST, WS_INTERNAL_PORT, $errno, $errstr, 0.15);
    if (!$fp) return false;
    fclose($fp);
    return true;
}

/** Public ws:// / wss:// URL the browser should connect to. */
function bc_realtime_public_url(): string {
    if (WS_PUBLIC_URL !== '') return WS_PUBLIC_URL;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host  = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return ($https ? 'wss' : 'ws') . '://' . $host . ':' . WS_PORT;
}

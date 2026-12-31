<?php
/**
 * BloodConnect - idempotent installer / migrator
 * ---------------------------------------------------------------
 * ONE script that brings ANY database (empty, old, half-migrated) up to the
 * schema the code expects (defined in includes/schema.php). Safe to run any
 * number of times - it never drops tables, columns or rows.
 *
 *   XAMPP:        http://localhost/<project>/install.php
 *                 (creates the `bloodconnect` database too)
 *   InfinityFree: create the empty database in the control panel, put its
 *                 credentials in config/db.php, then open https://<site>/install.php
 *   CLI:          php install.php [--force] [--admin=you@example.com]
 *
 * What it does: creates missing tables, adds missing columns (available_to_donate,
 * blood_requests.type, role, ...), creates password_resets / rate_limits, moves old
 * base64 images out of the database into uploads/, shrinks those columns to VARCHAR
 * paths, adds indexes + foreign keys, seeds the partner hospitals once and promotes
 * BC_ADMIN_EMAILS to admin.
 *
 * install.lock stores the schema version. The installer runs again by itself
 * whenever the code ships a newer schema (BC_SCHEMA_VERSION), so after an update
 * you just open install.php once more - no manual ALTER TABLE ever.
 * A logged-in admin can force a re-run with install.php?force=1.
 */
define('BC_INSTALLING', true);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/schema.php';
mysqli_report(MYSQLI_REPORT_OFF);
@set_time_limit(120);

$isCli    = (PHP_SAPI === 'cli');
$args     = $isCli ? ($argv ?? []) : [];
$force    = in_array('--force', $args, true);
$lockFile = __DIR__ . '/install.lock';
$log      = [];   // [level, message]  level: ok | add | fix | warn | err

$adminEmails = array_filter(array_map('trim', explode(',', BC_ADMIN_EMAILS)));
foreach ($args as $a) {
    if (strncmp($a, '--admin=', 8) === 0) $adminEmails[] = substr($a, 8);
}

function note(string $level, string $msg): void { global $log; $log[] = [$level, $msg]; }

function render(array $log, bool $isCli, bool $pending = false): void {
    $icons = ['ok' => 'OK  ', 'add' => 'ADD ', 'fix' => 'FIX ', 'warn' => 'WARN', 'err' => 'FAIL'];
    $hasErr = false;
    foreach ($log as $l) if ($l[0] === 'err') $hasErr = true;
    if ($isCli) {
        foreach ($log as [$lv, $m]) echo "[{$icons[$lv]}] $m\n";
        return;
    }
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex');
    $colors = ['ok' => '#6b7280', 'add' => '#15803d', 'fix' => '#1d4ed8', 'warn' => '#b45309', 'err' => '#b91c1c'];
    echo '<!doctype html><meta charset="utf-8"><meta name="robots" content="noindex"><title>BloodConnect installer</title>'
       . '<body style="font-family:system-ui,sans-serif;max-width:820px;margin:30px auto;padding:0 16px">'
       . '<h2>BloodConnect installer ' . ($hasErr ? '&#10060;' : ($pending ? '&#9203;' : '&#9989;')) . '</h2>';
    if ($pending && !$hasErr) {
        echo '<p style="background:#fff7ed;border:1px solid #fdba74;padding:10px;border-radius:6px">Not finished yet (large image migration). '
           . '<a href="install.php">Run it again</a> to continue.</p>';
    }
    echo '<pre style="line-height:1.6;white-space:pre-wrap">';
    foreach ($log as [$lv, $m]) {
        echo '<span style="color:' . $colors[$lv] . '"><b>[' . $icons[$lv] . ']</b> ' . htmlspecialchars($m) . "</span>\n";
    }
    echo '</pre>';
    if (!$hasErr && !$pending) echo '<p><a href="Login.php">Go to the site &rarr;</a></p>';
    echo '</body>';
}

/** Version recorded in install.lock (old lock files contain only a date => 0). */
function lockVersion(string $file): int {
    if (!is_file($file)) return -1;
    return preg_match('/version=(\d+)/', (string)file_get_contents($file), $m) ? (int)$m[1] : 0;
}

// ---------- connect ----------
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, BC_IS_LOCAL ? null : DB_NAME);
if ($conn->connect_error) {
    note('err', 'Cannot connect to MySQL: ' . $conn->connect_error);
    render($log, $isCli);
    exit(1);
}
$conn->set_charset('utf8mb4');

if (BC_IS_LOCAL) {
    $conn->query('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    if (!$conn->select_db(DB_NAME)) {
        note('err', 'Cannot select database `' . DB_NAME . '`: ' . $conn->error);
        render($log, $isCli);
        exit(1);
    }
    note('ok', 'Database `' . DB_NAME . '` is ready.');
} else {
    note('ok', 'Connected to hosted database `' . DB_NAME . '`.');
}

// ---------- lock / version gate ----------
$lockV = lockVersion($lockFile);
if (!$isCli && !empty($_GET['force'])) {
    // only a logged-in admin may force a re-run from the browser
    if (session_status() === PHP_SESSION_NONE) session_start();
    $uid = (int)($_SESSION['user_id'] ?? 0);
    if ($uid && bc_db_table_exists($conn, 'users')) {
        $r = $conn->query("SELECT role FROM users WHERE id = $uid")->fetch_row();
        $force = $r && $r[0] === 'admin';
    }
    session_write_close();
}
if ($lockV >= BC_SCHEMA_VERSION && !$force) {
    note('ok', 'Already installed and up to date (schema version ' . BC_SCHEMA_VERSION . ').');
    note('ok', 'Nothing to do. Delete install.lock, run "php install.php --force", or open install.php?force=1 as an admin to run it anyway.');
    render($log, $isCli);
    exit(0);
}
if ($lockV >= 0 && $lockV < BC_SCHEMA_VERSION) {
    note('fix', "install.lock is from schema version $lockV; upgrading to " . BC_SCHEMA_VERSION . '.');
}

// ---------- migrate ----------
$res = bc_migrate($conn, 'note', [
    'image_seconds' => $isCli ? 600 : 20,
    'admin_emails'  => $adminEmails,
]);

// uploads/ must exist and be writable for photos and chat images
$up = rtrim(UPLOAD_DIR, '/\\');
if (!is_dir($up)) @mkdir($up, 0755, true);
if (is_dir($up) && is_writable($up)) note('ok', 'Upload folder is writable: ' . $up);
else { note('warn', 'Upload folder is NOT writable: ' . $up . ' - photo and chat uploads will fail until you fix permissions.'); }

if ($res['ok'] && !$res['pending']) {
    if (@file_put_contents($lockFile, 'version=' . BC_SCHEMA_VERSION . "\n" . date('c') . "\n") === false) {
        note('warn', 'Could not write install.lock (read-only folder?). The schema is still up to date.');
    } else {
        note('ok', 'Done. install.lock written (schema version ' . BC_SCHEMA_VERSION . ').');
    }
}
render($log, $isCli, $res['pending']);
exit($res['ok'] ? 0 : 1);

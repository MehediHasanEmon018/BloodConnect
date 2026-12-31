<?php
// Database connection settings.
// - On XAMPP / localhost  -> uses the local MySQL (root, no password, DB "bloodconnect").
//   install.php creates that database automatically.
// - Anywhere else (InfinityFree) -> uses the hosted credentials below.
// - BC_DB_HOST / BC_DB_USER / BC_DB_PASS / BC_DB_NAME environment variables override
//   these values (used by the PHPUnit tests and the realtime server).

$__bcHost  = $_SERVER['HTTP_HOST'] ?? '';
$__bcLocal = (getenv('BC_ENV') === 'local')
    || (PHP_SAPI === 'cli' && getenv('BC_ENV') !== 'production')   // php install.php / tests / realtime server
    || (bool)preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$/i', $__bcHost);

if (!defined('BC_IS_LOCAL')) define('BC_IS_LOCAL', $__bcLocal);

if (BC_IS_LOCAL) {
    $__bcDb = ['localhost', 'root', '', 'bloodconnect'];
} else {
    // InfinityFree hosting
    $__bcDb = ['YOUR_DB_HOST', 'YOUR_DB_USER', 'YOUR_DB_PASSWORD', 'YOUR_DB_NAME'];
}
foreach (['DB_HOST' => 0, 'DB_USER' => 1, 'DB_PASS' => 2, 'DB_NAME' => 3] as $__k => $__i) {
    $__env = getenv('BC_' . $__k);
    if (!defined($__k)) define($__k, $__env !== false ? $__env : $__bcDb[$__i]);
}
unset($__bcDb, $__k, $__i, $__env);

// install.php sets BC_INSTALLING and opens its own connection
// (the local database may not exist yet at that point).
if (!defined('BC_INSTALLING')) {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        die("Database connection failed: " . $conn->connect_error);
    }

    $conn->set_charset("utf8mb4");
}

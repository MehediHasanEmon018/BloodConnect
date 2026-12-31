<?php
/**
 * PHPUnit bootstrap: builds a throw-away database `bloodconnect_test` with the real
 * installer code (bc_migrate) and loads the application's function libraries.
 */
error_reporting(E_ALL);

$testDb = getenv('BC_TEST_DB_NAME') ?: 'bloodconnect_test';
if (stripos($testDb, 'test') === false) {
    fwrite(STDERR, "Refusing to run: the test database name must contain 'test' (it is dropped).\n");
    exit(1);
}
putenv('BC_DB_NAME=' . $testDb);
if (getenv('BC_DB_HOST') === false) putenv('BC_DB_HOST=127.0.0.1');
putenv('BC_ENV=local');
putenv('WS_ENABLED=0');                                      // never talk to a running chat server
putenv('BC_APP_SECRET=' . str_repeat('t', 64));              // deterministic, no config/secret.php needed

$uploadDir = sys_get_temp_dir() . '/bloodconnect-test-uploads-' . getmypid();
putenv('UPLOAD_DIR=' . $uploadDir);
register_shutdown_function(function () use ($uploadDir) {
    if (!is_dir($uploadDir)) return;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploadDir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    rmdir($uploadDir);
});

define('BC_INSTALLING', true);
$root = dirname(__DIR__);
require_once $root . '/config/db.php';
require_once $root . '/config/app.php';
require_once $root . '/includes/schema.php';
require_once $root . '/includes/security.php';
require_once $root . '/includes/uploads.php';
require_once $root . '/includes/donation_rules.php';
require_once $root . '/includes/stats.php';
require_once $root . '/includes/account.php';
require_once $root . '/includes/admin.php';
require_once $root . '/includes/realtime.php';

$autoload = $root . '/vendor/autoload.php';
if (is_file($autoload)) require $autoload;
require_once __DIR__ . "/BcTestCase.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$server = new mysqli(DB_HOST, DB_USER, DB_PASS);
$server->set_charset('utf8mb4');
$server->query("DROP DATABASE IF EXISTS `$testDb`");
$server->query("CREATE DATABASE `$testDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$server->select_db($testDb);

$log = [];
$res = bc_migrate($server, function ($lvl, $msg) use (&$log) { $log[] = "[$lvl] $msg"; }, ['image_seconds' => 30]);
if (!$res['ok']) {
    fwrite(STDERR, "Test schema could not be created:\n" . implode("\n", $log) . "\n");
    exit(1);
}
BcTestCase::$conn = $server;

register_shutdown_function(function () use ($server, $testDb) {
    try { $server->query("DROP DATABASE IF EXISTS `$testDb`"); } catch (Throwable $e) {}
});

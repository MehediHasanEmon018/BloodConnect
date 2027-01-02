<?php
// General application settings (admin bootstrap, uploads, real-time chat).
// Each value can also come from an environment variable of the same name.

if (!function_exists('bc_env')) {
    function bc_env(string $key, $default) {
        $v = getenv($key);
        if ($v === false || $v === '') return $default;
        if (is_bool($default)) return in_array(strtolower($v), ['1', 'true', 'yes', 'on'], true);
        if (is_int($default))  return (int)$v;
        return $v;
    }
}

// ---------------------------------------------------------------- admin
// Comma-separated e-mails that install.php promotes to admin (the account must
// already be registered). You can also run:  php install.php --admin=you@example.com
// After that, admins can promote other users from admin/users.php.
define('BC_ADMIN_EMAILS', bc_env('BC_ADMIN_EMAILS', 'shasanmu59@gmail.com'));

// ---------------------------------------------------------------- password reset link
// Domains the site is served from. A reset link uses the domain the user is on only if
// it is listed here (or is localhost on your own PC); otherwise MAIL_APP_URL is used.
define('BC_TRUSTED_HOSTS', bc_env('BC_TRUSTED_HOSTS', 'blooodconnect.rf.gd,bloodconnectbd.42web.io'));

// ---------------------------------------------------------------- uploads
// Profile photos, cover images, post images and chat attachments are saved here
// (only the relative path goes into the database) and streamed by media.php.
define('UPLOAD_DIR',          bc_env('UPLOAD_DIR', dirname(__DIR__) . '/uploads'));
define('UPLOAD_MAX_BYTES',    bc_env('UPLOAD_MAX_BYTES', 8 * 1024 * 1024));   // raw upload limit
define('UPLOAD_MAX_PIXELS',   bc_env('UPLOAD_MAX_PIXELS', 40000000));          // refuse "decompression bombs"
define('UPLOAD_JPEG_QUALITY', bc_env('UPLOAD_JPEG_QUALITY', 82));

// Longest side (px) each kind of image is resized down to before saving.
define('UPLOAD_SIZES', [
    'avatars'   => 512,
    'covers'    => 1600,
    'posts'     => 1280,
    'chat'      => 1600,
    'hospitals' => 1200,
]);

// ---------------------------------------------------------------- real-time chat
// The WebSocket server (realtime/server.php, Ratchet) needs a long-running PHP
// process, so it works on XAMPP / a VPS but NOT on InfinityFree. When it is not
// running, Chat.php silently falls back to HTTP polling.
// Default: on for localhost/XAMPP, off elsewhere (set WS_ENABLED=1 on a VPS that runs the server).
define('WS_ENABLED',       bc_env('WS_ENABLED', defined('BC_IS_LOCAL') ? (bool)BC_IS_LOCAL : false));
define('WS_PUBLIC_URL',    bc_env('WS_PUBLIC_URL', ''));        // '' = ws(s)://<this host>:WS_PORT
define('WS_BIND',          bc_env('WS_BIND', '0.0.0.0'));
define('WS_PORT',          bc_env('WS_PORT', 8080));
define('WS_INTERNAL_HOST', bc_env('WS_INTERNAL_HOST', '127.0.0.1'));
define('WS_INTERNAL_PORT', bc_env('WS_INTERNAL_PORT', 8081));   // PHP -> WS server push channel (localhost only)

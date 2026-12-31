<?php
// Streams uploaded images from uploads/ (direct access to that folder is blocked by .htaccess).
//   media.php?f=avatars/2026/12/<32 hex>.jpg
// - avatars, covers, posts, hospitals: any logged-in user
// - chat: only the sender and the receiver of that message (and admins)
// Sends ETag / Last-Modified so browsers cache the file and revalidate cheaply.
require_once __DIR__ . '/includes/auth.php';

function bc_media_fail(int $code): void {
    http_response_code($code);
    header('Content-Type: text/plain');
    header('Cache-Control: no-store');
    exit($code === 404 ? 'Not found' : 'Forbidden');
}

$f   = (string)($_GET['f'] ?? '');
$rel = 'uploads/' . $f;
if (!bc_is_upload_path($rel)) bc_media_fail(404);   // strict whitelist: no "..", no other folders/extensions

$kind = explode('/', $f, 2)[0];

if (!isLoggedIn()) bc_media_fail(403);
$me = (int)$_SESSION['user_id'];
$admin = isAdmin();
session_write_close();                               // don't block other requests while streaming

if ($kind === 'chat' && !$admin) {
    $s = $conn->prepare("SELECT 1 FROM messages WHERE image = ? AND (sender_id = ? OR receiver_id = ?) LIMIT 1");
    $s->bind_param("sii", $rel, $me, $me);
    $s->execute();
    $allowed = $s->get_result()->num_rows > 0;
    $s->close();
    if (!$allowed) bc_media_fail(403);
}

$abs = bc_upload_abs($rel);
if (!is_file($abs)) bc_media_fail(404);

$size  = filesize($abs);
$mtime = filemtime($abs);
$etag  = '"' . substr(sha1($rel . '|' . $size . '|' . $mtime), 0, 20) . '"';
$mime  = str_ends_with($abs, '.png') ? 'image/png' : 'image/jpeg';

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline');
// file names are random and never reused, so they can be cached for a long time (privately)
header('Cache-Control: private, max-age=2592000, immutable');
header('ETag: ' . $etag);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');

$inm = $_SERVER['HTTP_IF_NONE_MATCH'] ?? '';
$ims = $_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '';
if (($inm !== '' && trim($inm) === $etag) || ($inm === '' && $ims !== '' && strtotime($ims) >= $mtime)) {
    http_response_code(304);
    exit;
}

header('Content-Length: ' . $size);
if ($_SERVER['REQUEST_METHOD'] === 'HEAD') exit;
while (ob_get_level() > 0) ob_end_clean();
readfile($abs);

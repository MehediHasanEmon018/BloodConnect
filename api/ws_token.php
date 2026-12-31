<?php
// Short-lived signed token that lets Chat.php open an authenticated WebSocket.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/realtime.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
if (!isLoggedIn()) { http_response_code(401); exit(json_encode(["success" => false])); }

$uid = (int)$_SESSION['user_id'];
session_write_close();

if (!bc_realtime_available()) {
    exit(json_encode(["success" => true, "enabled" => false]));   // client keeps using polling
}
echo json_encode([
    "success" => true,
    "enabled" => true,
    "url"     => bc_realtime_public_url(),
    "token"   => bc_sign_token(['uid' => $uid, 'purpose' => 'ws'], 120),
]);

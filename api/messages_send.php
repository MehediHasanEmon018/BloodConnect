<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/realtime.php';
header('Content-Type: application/json');
if (!isLoggedIn()) { http_response_code(401); exit(json_encode(["success" => false])); }

$receiverId = (int)($_POST['receiverId'] ?? 0);
$message    = trim($_POST['message'] ?? '');
$senderId   = $_SESSION['user_id'];

// Attachment (file upload or base64 data URL): resized, saved under uploads/chat, only the path is stored.
[$imgOk, $image] = bc_image_from_request('image', 'chat');
if (!$imgOk) exit(json_encode(["success" => false, "message" => $image]));

$result = bc_send_message($conn, (int)$senderId, $receiverId, $message, $image ?: null);
if (!$result['success']) bc_delete_upload($image);   // refused message: remove its attachment
echo json_encode($result);

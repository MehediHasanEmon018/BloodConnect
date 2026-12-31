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

if (!$receiverId || ($message === '' && !$image)) {
    exit(json_encode(["success" => false, "message" => "Message cannot be empty."]));
}

$stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, image) VALUES (?,?,?,?)");
$stmt->bind_param("iiss", $senderId, $receiverId, $message, $image);
$stmt->execute();

$id = $stmt->insert_id;

// Real-time: tell both browsers over the WebSocket server (silently does nothing if it isn't running).
bc_realtime_publish([$receiverId, (int)$senderId], ["type" => "message", "id" => $id, "from" => (int)$senderId, "to" => $receiverId]);

echo json_encode(["success" => true, "id" => $id]);

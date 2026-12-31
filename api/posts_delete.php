<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
if (!isLoggedIn()) { http_response_code(401); exit(json_encode(["success" => false])); }

$postId = (int)($_POST['postId'] ?? 0);
$userId = $_SESSION['user_id'];

$img = $conn->prepare("SELECT image FROM posts WHERE id = ? AND user_id = ?");
$img->bind_param("ii", $postId, $userId);
$img->execute();
$imagePath = $img->get_result()->fetch_row()[0] ?? null;
$img->close();

$stmt = $conn->prepare("DELETE FROM posts WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $postId, $userId);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    bc_delete_upload($imagePath);   // the post's image file on disk
    echo json_encode(["success" => true]);
} else {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Post not found or not yours."]);
}

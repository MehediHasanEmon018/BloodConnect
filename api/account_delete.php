<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account.php';
header('Content-Type: application/json');
if (!isLoggedIn()) { http_response_code(401); exit(json_encode(["success" => false])); }

$userId = (int)$_SESSION['user_id'];

// the last admin cannot delete their account (nobody could reach the admin panel any more)
if (isAdmin() && (int)$conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetch_row()[0] <= 1) {
    exit(json_encode(["success" => false, "message" => "You are the only admin. Make someone else admin first."]));
}

// deletes the row (posts, messages... cascade) and the user's uploaded files
bc_delete_user($conn, $userId);

$_SESSION = [];
session_destroy();

echo json_encode(["success" => true]);

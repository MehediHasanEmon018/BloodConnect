<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
if (!isLoggedIn()) { http_response_code(401); exit(json_encode(["success" => false])); }

$id = (int)($_POST['id'] ?? 0);
$userId = $_SESSION['user_id'];

require_once __DIR__ . '/../includes/donation_rules.php';
echo json_encode(["success" => bc_delete_donation($conn, $id, (int)$userId)]);

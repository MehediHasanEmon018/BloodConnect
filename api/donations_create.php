<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
if (!isLoggedIn()) { http_response_code(401); exit(json_encode(["success" => false])); }

$hospital = trim($_POST['hospital'] ?? '');
if ($hospital === '') exit(json_encode(["success" => false, "message" => "Hospital name is required."]));

$userId = (int)$_SESSION['user_id'];

require_once __DIR__ . '/../includes/donation_rules.php';
echo json_encode(bc_log_donation($conn, $userId, $hospital));

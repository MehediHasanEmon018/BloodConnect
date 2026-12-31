<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/donation_rules.php';
header('Content-Type: application/json');
if (!isLoggedIn()) { http_response_code(401); exit(json_encode(["success" => false])); }

$requestId = (int)($_POST['requestId'] ?? 0);
$donorId   = (int)($_POST['donorId'] ?? 0);

if (!$requestId || !$donorId) exit(json_encode(["success" => false, "message" => "Missing requestId or donorId."]));

$result = bc_complete_request($conn, $requestId, (int)$_SESSION['user_id'], $donorId);
if (isset($result['status'])) { http_response_code($result['status']); unset($result['status']); }
echo json_encode($result);

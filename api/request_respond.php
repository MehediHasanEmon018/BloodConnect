<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/donation_rules.php';
header('Content-Type: application/json');
if (!isLoggedIn()) { http_response_code(401); exit(json_encode(["success" => false])); }

$requestId = (int)($_POST['requestId'] ?? 0);
$donorId = $_SESSION['user_id'];

if (!$requestId) exit(json_encode(["success" => false, "message" => "Missing requestId"]));

// Rate limit: 30 offers per hour per donor.
bc_rate_limit_or_die($conn, [[bc_rate_key('respond', (string)$donorId), 30, 3600]], 'offers');

echo json_encode(bc_offer_donation($conn, $requestId, (int)$donorId));

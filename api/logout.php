<?php
require_once __DIR__ . '/../includes/auth.php';   // POST + CSRF token required
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    exit(json_encode(["success" => false, "message" => "Use POST."]));
}
$_SESSION = [];
session_destroy();
header('Content-Type: application/json');
echo json_encode(["success" => true]);

<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(["success" => false, "message" => "Method not allowed"]));
}

$email    = trim(strtolower($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    exit(json_encode(["success" => false, "message" => "Email and password are required."]));
}

// Rate limit (failed attempts only): 5 per 15 min for this e-mail from this IP,
// 30 per 15 min from one IP (password spraying), 50 per hour for one account.
$ip = bc_client_ip();
$buckets = [
    [bc_rate_key('login-ipacct', $ip, $email), 5,  900],
    [bc_rate_key('login-ip', $ip),             30, 900],
    [bc_rate_key('login-acct', $email),        50, 3600],
];
bc_rate_check_or_die($conn, $buckets, 'failed login attempts');

$stmt = $conn->prepare("SELECT id, password_hash FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($password, $user['password_hash'])) {
    foreach ($buckets as [$b, $limit, $window]) bc_rate_hit($conn, $b, $limit, $window);
    exit(json_encode(["success" => false, "message" => "Incorrect email or password."]));
}

bc_rate_clear($conn, $buckets[0][0]);
session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
bc_session_bind($conn, (int)$user['id']);
echo json_encode(["success" => true, "message" => "Login successful."]);

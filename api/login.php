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
// Count the attempt BEFORE checking the password, so parallel requests cannot slip past
// the limit. A refused or successful attempt is given back: only failures stay counted.
$release = function () use ($conn, $buckets) {
    $s = $conn->prepare("UPDATE rate_limits SET hits = hits - 1 WHERE bucket = ? AND hits > 0");
    foreach ($buckets as [$b]) { $s->bind_param('s', $b); $s->execute(); }
    $s->close();
};
$retry = 0;
foreach ($buckets as [$b, $limit, $window]) {
    $r = bc_rate_hit($conn, $b, $limit, $window);
    if (!$r['allowed']) $retry = max($retry, $r['retry_after']);
}
if ($retry > 0) {
    $release();
    bc_rate_deny($retry, 'failed login attempts');
}

$stmt = $conn->prepare("SELECT id, password_hash FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($password, $user['password_hash'])) {
    exit(json_encode(["success" => false, "message" => "Incorrect email or password."]));
}

$release();
bc_rate_clear($conn, $buckets[0][0]);
session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
bc_session_bind($conn, (int)$user['id']);
echo json_encode(["success" => true, "message" => "Login successful."]);

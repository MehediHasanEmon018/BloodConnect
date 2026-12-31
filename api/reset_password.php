<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

function fail(string $msg): void { exit(json_encode(["success" => false, "message" => $msg])); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); fail("Invalid request."); }

$token    = trim($_POST['token'] ?? '');
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm'] ?? '';

if (!preg_match('/^[a-f0-9]{64}$/', $token)) fail("This reset link is invalid or has expired. Please request a new one.");
if (strlen($password) < 6)                    fail("Password must be at least 6 characters.");
if ($password !== $confirm)                   fail("Passwords do not match.");

$hash = hash('sha256', $token);

$conn->begin_transaction();
try {
    $s = $conn->prepare("SELECT id, user_id FROM password_resets
                         WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
                         LIMIT 1 FOR UPDATE");
    $s->bind_param("s", $hash);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    $s->close();

    if (!$row) {
        $conn->rollback();
        fail("This reset link is invalid or has expired. Please request a new one.");
    }

    $newHash = password_hash($password, PASSWORD_DEFAULT);
    $u = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $u->bind_param("si", $newHash, $row['user_id']);
    $u->execute();
    $u->close();

    // burn this token and any other open ones for the account
    $m = $conn->prepare("UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL");
    $m->bind_param("i", $row['user_id']);
    $m->execute();
    $m->close();

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    error_log('[BloodConnect] reset failed: ' . $e->getMessage());
    fail("Something went wrong. Please try again.");
}

echo json_encode(["success" => true, "message" => "Password updated. Redirecting to login...", "redirect" => "Login.php"]);

<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(["success" => false, "message" => "Invalid request."]));
}

$email = trim(strtolower($_POST['email'] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit(json_encode(["success" => false, "message" => "Please enter a valid email address."]));
}

// Rate limit (same for existing and unknown e-mails, so it reveals nothing).
bc_rate_limit_or_die($conn, [
    [bc_rate_key('forgot-ip', bc_client_ip()), 10, 3600],
    [bc_rate_key('forgot-email', $email),       5, 3600],
], 'password reset requests');

// Same answer whether or not the account exists, so emails can't be enumerated.
$generic = "If an account exists for that email, a reset link has been sent. "
         . "Please check your inbox (and Spam folder). The link is valid for " . PASSWORD_RESET_MINUTES . " minutes.";

$stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$job = null;
if ($user) {
    $uid = (int)$user['id'];

    // housekeeping: drop tokens that expired more than a day ago
    $conn->query("DELETE FROM password_resets WHERE expires_at < (NOW() - INTERVAL 1 DAY)");

    // cooldown: at most one mail per account per minute
    $c = $conn->prepare("SELECT 1 FROM password_resets WHERE user_id = ? AND created_at > (NOW() - INTERVAL 60 SECOND) LIMIT 1");
    $c->bind_param("i", $uid);
    $c->execute();
    $recent = $c->get_result()->num_rows > 0;
    $c->close();

    if (!$recent) {
        $token = bin2hex(random_bytes(32));          // goes only into the e-mailed link
        $hash  = hash('sha256', $token);             // only the hash is stored

        $d = $conn->prepare("DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL");
        $d->bind_param("i", $uid);
        $d->execute();
        $d->close();

        $mins = (int)PASSWORD_RESET_MINUTES;
        $i = $conn->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))");
        $i->bind_param("isi", $uid, $hash, $mins);
        $i->execute();
        $rowId = $i->insert_id;
        $i->close();

        $job = ['row' => $rowId, 'token' => $token, 'name' => $user['name']];
    }
}

function bc_send_reset(mysqli $conn, string $email, array $job): array {
    $link = bc_base_url() . '/ResetPassword.php?token=' . $job['token'];
    $name = htmlspecialchars($job['name'], ENT_QUOTES, 'UTF-8');
    $mins = (int)PASSWORD_RESET_MINUTES;

    $html = '<div style="font-family:Arial,sans-serif;max-width:520px;margin:auto;color:#222">'
          . '<h2 style="color:#d92525">BloodConnect</h2>'
          . "<p>Hi $name,</p>"
          . '<p>We received a request to reset your password. Click the button below to choose a new one. '
          . "This link works once and expires in $mins minutes.</p>"
          . '<p style="margin:24px 0"><a href="' . htmlspecialchars($link, ENT_QUOTES) . '" '
          . 'style="background:#d92525;color:#fff;padding:12px 22px;border-radius:6px;text-decoration:none">Reset password</a></p>'
          . '<p style="font-size:13px;color:#666">Button not working? Copy this link into your browser:<br>'
          . htmlspecialchars($link) . '</p>'
          . '<p style="font-size:13px;color:#666">If you did not request this, you can safely ignore this email - your password will not change.</p>'
          . '</div>';
    $text = "Hi {$job['name']},\n\nReset your BloodConnect password (valid $mins minutes, one use):\n$link\n\n"
          . "If you did not request this, ignore this email.";

    [$ok, $err] = bc_send_mail($email, $job['name'], 'Reset your BloodConnect password', $html, $text);
    if (!$ok) {
        error_log('[BloodConnect] reset mail failed: ' . $err);
        $del = $conn->prepare("DELETE FROM password_resets WHERE id = ?");
        $del->bind_param("i", $job['row']);
        $del->execute();
        $del->close();
    }
    return [$ok, $err];
}

session_write_close();   // don't hold the session lock while talking to SMTP
set_time_limit(40);

if ($job && MAIL_DEBUG) {
    // testing mode: show the real error
    [$ok, $err] = bc_send_reset($conn, $email, $job);
    exit(json_encode($ok
        ? ["success" => true,  "message" => $generic]
        : ["success" => false, "message" => "Mail could not be sent: " . $err]));
}

// Normal mode: answer immediately, send the mail afterwards, so response time
// doesn't reveal whether the account exists.
$payload = json_encode(["success" => true, "message" => $generic]);
ignore_user_abort(true);
if (function_exists('fastcgi_finish_request')) {
    echo $payload;
    fastcgi_finish_request();
} else {
    header('Content-Length: ' . strlen($payload));
    header('Connection: close');
    echo $payload;
    while (ob_get_level() > 0) ob_end_flush();
    flush();
}
if ($job) bc_send_reset($conn, $email, $job);

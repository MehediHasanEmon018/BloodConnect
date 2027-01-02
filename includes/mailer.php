<?php
// Thin PHPMailer wrapper. PHPMailer is bundled in includes/PHPMailer (no Composer needed).
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

/** Base URL of the project root (works when called from a script inside /api). */
function bc_base_url(): string {
    $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
    $name = preg_replace('/:\d+$/', '', $host);
    // never trust the Host header blindly: a forged one would send the token to an attacker
    $local = in_array($name, ['localhost', '127.0.0.1', '[::1]'], true)
          && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    $trusted = in_array($name, array_map('trim', explode(',', strtolower(BC_TRUSTED_HOSTS))), true);
    if (!$local && !$trusted && MAIL_APP_URL !== '') return rtrim(MAIL_APP_URL, '/');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
          || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $dir = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
    return ($https ? 'https' : 'http') . '://' . ($host ?: 'localhost') . $dir;
}

/** @return array{0:bool,1:string} [sent?, error message] */
function bc_send_mail(string $toEmail, string $toName, string $subject, string $html, string $text): array {
    if (MAIL_USERNAME === '' || MAIL_PASSWORD === '') {
        return [false, 'SMTP is not configured: fill MAIL_USERNAME and MAIL_PASSWORD in config/mail.php'];
    }
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host     = MAIL_HOST;
        $mail->Port     = MAIL_PORT;
        $mail->SMTPAuth = true;
        $mail->Username = MAIL_USERNAME;
        $mail->Password = str_replace(' ', '', MAIL_PASSWORD);
        if (MAIL_SECURE === 'ssl')      $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        elseif (MAIL_SECURE === 'tls')  $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        else { $mail->SMTPSecure = ''; $mail->SMTPAutoTLS = false; }
        $mail->Timeout  = 15;
        $mail->CharSet  = 'UTF-8';
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $text;
        $mail->send();
        return [true, ''];
    } catch (MailException $e) {
        return [false, $mail->ErrorInfo ?: $e->getMessage()];
    }
}

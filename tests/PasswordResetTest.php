<?php
require_once dirname(__DIR__) . '/includes/mailer.php';

final class PasswordResetTest extends BcTestCase
{
    public function testPasswordChangeLogsOutOldSessions(): void
    {
        $id = $this->makeUser();
        $_SESSION['user_id'] = $id;
        bc_session_bind(self::$conn, $id);

        bc_session_check(self::$conn);
        $this->assertSame($id, $_SESSION['user_id']);

        $hash = password_hash('another-pass', PASSWORD_DEFAULT);
        self::$conn->query("UPDATE users SET password_hash = '$hash' WHERE id = $id");
        bc_session_check(self::$conn);
        $this->assertArrayNotHasKey('user_id', $_SESSION);
    }

    public function testResetLinkUsesOnlyTrustedHosts(): void
    {
        $backup = $_SERVER;
        $_SERVER['SCRIPT_NAME'] = '/api/forgot_password.php';
        $_SERVER['REMOTE_ADDR'] = '203.0.113.5';
        $_SERVER['HTTPS'] = 'on';

        $_SERVER['HTTP_HOST'] = 'bloodconnectbd.42web.io';
        $this->assertSame('https://bloodconnectbd.42web.io', bc_base_url());

        foreach (['evil.example', 'localhost'] as $forged) {
            $_SERVER['HTTP_HOST'] = $forged;
            $this->assertSame(rtrim(MAIL_APP_URL, '/'), bc_base_url());
        }

        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_HOST'] = 'localhost';
        $_SERVER['SCRIPT_NAME'] = '/bloodconnect/api/forgot_password.php';
        unset($_SERVER['HTTPS']);
        $this->assertSame('http://localhost/bloodconnect', bc_base_url());

        $_SERVER = $backup;
    }
}

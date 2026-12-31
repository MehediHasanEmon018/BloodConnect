<?php
/** Requirement 4: CSRF tokens, rate limiting and signed tokens. */
final class SecurityTest extends BcTestCase
{
    public function testCsrfTokenMustMatchTheSession(): void
    {
        $token = bc_csrf_token();
        $this->assertSame(64, strlen($token));
        $this->assertSame($token, bc_csrf_token(), 'stable within a session');

        $this->assertTrue(bc_csrf_valid($token));
        $this->assertFalse(bc_csrf_valid(''));
        $this->assertFalse(bc_csrf_valid(str_repeat('a', 64)));

        $_POST['_csrf'] = $token;
        $this->assertTrue(bc_csrf_valid());
        $_POST = [];
        $_SERVER['HTTP_X_CSRF_TOKEN'] = $token;
        $this->assertTrue(bc_csrf_valid());
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);
        $this->assertFalse(bc_csrf_valid());

        $new = bc_csrf_rotate();
        $this->assertNotSame($token, $new);
        $this->assertFalse(bc_csrf_valid($token));
        $this->assertStringContainsString($new, bc_csrf_field());
    }

    public function testOnlyStateChangingMethodsNeedCsrf(): void
    {
        foreach (['GET' => false, 'HEAD' => false, 'POST' => true, 'DELETE' => true, 'PUT' => true] as $m => $expected) {
            $_SERVER['REQUEST_METHOD'] = $m;
            $this->assertSame($expected, bc_is_state_changing(), $m);
        }
        $_SERVER['REQUEST_METHOD'] = 'GET';
    }

    public function testRateLimitBlocksAfterLimitAndResetsAfterWindow(): void
    {
        $b = bc_rate_key('test', '1.2.3.4');
        for ($i = 1; $i <= 3; $i++) $this->assertTrue(bc_rate_hit(self::$conn, $b, 3, 60)['allowed'], "hit $i");
        $denied = bc_rate_hit(self::$conn, $b, 3, 60);
        $this->assertFalse($denied['allowed']);
        $this->assertGreaterThan(0, $denied['retry_after']);
        $this->assertFalse(bc_rate_exhausted(self::$conn, $b, 3)['allowed']);

        self::$conn->query("UPDATE rate_limits SET reset_at = NOW() - INTERVAL 1 SECOND");
        $this->assertTrue(bc_rate_exhausted(self::$conn, $b, 3)['allowed']);
        $this->assertSame(1, bc_rate_hit(self::$conn, $b, 3, 60)['hits'], 'new window starts at 1');

        bc_rate_clear(self::$conn, $b);
        $this->assertSame(0, bc_rate_peek(self::$conn, $b, 3)['hits']);
    }

    public function testRateBucketsAreIndependentAndDoNotStoreRawEmails(): void
    {
        $a = bc_rate_key('login-acct', 'alice@example.com');
        $b = bc_rate_key('login-acct', 'bob@example.com');
        $this->assertNotSame($a, $b);
        $this->assertStringNotContainsString('alice', $a);
        bc_rate_hit(self::$conn, $a, 1, 60);
        bc_rate_hit(self::$conn, $a, 1, 60);
        $this->assertFalse(bc_rate_peek(self::$conn, $a, 1)['allowed']);
        $this->assertTrue(bc_rate_peek(self::$conn, $b, 1)['allowed']);
    }

    public function testSignedTokensRejectTamperingAndExpiry(): void
    {
        $t = bc_sign_token(['uid' => 5, 'purpose' => 'ws'], 60);
        $this->assertSame(5, bc_verify_token($t)['uid']);

        [$body, $sig] = explode('.', $t);
        $forged = bc_b64url_encode(json_encode(['uid' => 1, 'purpose' => 'ws', 'exp' => time() + 60])) . '.' . $sig;
        $this->assertNull(bc_verify_token($forged));
        $this->assertNull(bc_verify_token($t, str_repeat('x', 64)), 'other secret');
        $this->assertNull(bc_verify_token(bc_sign_token(['uid' => 5], -5)), 'expired');
        $this->assertNull(bc_verify_token('garbage'));
    }

    public function testRealtimeFramesAreSigned(): void
    {
        $frame = json_decode(trim(bc_realtime_frame([3, 3, '4'], ['type' => 'message', 'id' => 9])), true);
        $this->assertSame(hash_hmac('sha256', $frame['body'], bc_app_secret()), $frame['sig']);
        $this->assertSame([3, 4], json_decode($frame['body'], true)['users']);
        $this->assertFalse(bc_realtime_publish([1], ['type' => 'x']), 'disabled in tests -> silent no-op');
    }
}

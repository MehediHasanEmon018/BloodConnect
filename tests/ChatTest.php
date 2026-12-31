<?php
/** Requirement 5: chat messages are stored and only signed events reach the WebSocket server. */
final class ChatTest extends BcTestCase
{
    public function testMessageIsStored(): void
    {
        $a = $this->makeUser();
        $b = $this->makeUser();
        $res = bc_send_message(self::$conn, $a, $b, '  hello  ');
        $this->assertTrue($res['success']);
        $this->assertSame('hello', $this->scalar("SELECT message FROM messages WHERE id = {$res['id']}"));
    }

    public function testBadMessagesAreRefused(): void
    {
        $a = $this->makeUser();
        $b = $this->makeUser();
        $this->assertFalse(bc_send_message(self::$conn, $a, $b, '   ')['success']);
        $this->assertFalse(bc_send_message(self::$conn, $a, $a, 'me')['success']);
        $this->assertFalse(bc_send_message(self::$conn, $a, 999999, 'nobody')['success']);
        $this->assertSame(0, (int)$this->scalar('SELECT COUNT(*) FROM messages'));
    }

    public function testInternalFrameRoundTripAndTampering(): void
    {
        $line = trim(bc_realtime_frame([3, 3, 7], ['type' => 'message', 'id' => 1]));
        $frame = bc_realtime_parse_frame($line);
        $this->assertSame([3, 7], $frame['users']);
        $this->assertSame('message', $frame['payload']['type']);

        $outer = json_decode($line, true);
        $outer['body'] = str_replace('"message"', '"hacked"', $outer['body']);
        $this->assertNull(bc_realtime_parse_frame(json_encode($outer)));
        $this->assertNull(bc_realtime_parse_frame('not json'));
    }

    public function testSocketTokenExpiresAndCannotBeForged(): void
    {
        $this->assertSame(5, bc_verify_token(bc_sign_token(['uid' => 5, 'purpose' => 'ws'], 60))['uid']);
        $this->assertNull(bc_verify_token(bc_sign_token(['uid' => 5], -1)));
        $this->assertNull(bc_verify_token(bc_sign_token(['uid' => 5], 60, str_repeat('x', 64))));
    }
}

<?php
// Bridge between normal PHP requests and the WebSocket server (realtime/server.php).
// PHP pushes small JSON events to the server over a localhost TCP socket; the server
// forwards them to the browsers of the given users. If the server is not running
// (e.g. on InfinityFree) everything silently falls back to HTTP polling.
require_once dirname(__DIR__) . '/config/app.php';
require_once __DIR__ . '/security.php';

/** Sign an internal event so only this app (same secret) can inject events. */
function bc_realtime_frame(array $userIds, array $payload): string {
    $body = json_encode(['users' => array_values(array_unique(array_map('intval', $userIds))), 'payload' => $payload, 'ts' => time()]);
    return json_encode(['body' => $body, 'sig' => hash_hmac('sha256', $body, bc_app_secret())]) . "\n";
}

/** Validate one line from the internal channel. @return array|null null if forged, malformed or stale */
function bc_realtime_parse_frame(string $line): ?array {
    $outer = json_decode($line, true);
    if (!is_array($outer) || !isset($outer['body'], $outer['sig'])) return null;
    if (!hash_equals(hash_hmac('sha256', (string)$outer['body'], bc_app_secret()), (string)$outer['sig'])) return null;
    $inner = json_decode((string)$outer['body'], true);
    if (!is_array($inner) || abs(time() - (int)($inner['ts'] ?? 0)) > 60) return null;   // no replays of old frames
    return $inner;
}

/** Fire-and-forget push. @return bool true if the server accepted the event */
function bc_realtime_publish(array $userIds, array $payload): bool {
    if (!WS_ENABLED || !$userIds || !function_exists('fsockopen')) return false;
    $fp = @fsockopen(WS_INTERNAL_HOST, WS_INTERNAL_PORT, $errno, $errstr, 0.25);
    if (!$fp) return false;
    stream_set_timeout($fp, 0, 250000);
    $ok = @fwrite($fp, bc_realtime_frame($userIds, $payload)) !== false;
    fclose($fp);
    return $ok;
}

/** Is the WebSocket server up? (cheap localhost probe) */
function bc_realtime_available(): bool {
    if (!WS_ENABLED || !function_exists('fsockopen')) return false;
    $fp = @fsockopen(WS_INTERNAL_HOST, WS_INTERNAL_PORT, $errno, $errstr, 0.15);
    if (!$fp) return false;
    fclose($fp);
    return true;
}

/** Public ws:// / wss:// URL the browser should connect to. */
function bc_realtime_public_url(): string {
    if (WS_PUBLIC_URL !== '') return WS_PUBLIC_URL;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host  = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return ($https ? 'wss' : 'ws') . '://' . $host . ':' . WS_PORT;
}

/**
 * Store a chat message and notify both users. Used by api/messages_send.php and the tests.
 * @return array{success:bool, message?:string, id?:int}
 */
function bc_send_message(mysqli $conn, int $senderId, int $receiverId, string $message, ?string $image = null): array {
    $message = trim($message);
    if (!$receiverId || ($message === '' && !$image)) return ['success' => false, 'message' => "Message cannot be empty."];
    if ($receiverId === $senderId) return ['success' => false, 'message' => "You cannot message yourself."];

    $u = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $u->bind_param("i", $receiverId);
    $u->execute();
    $found = $u->get_result()->num_rows > 0;
    $u->close();
    if (!$found) return ['success' => false, 'message' => "That user no longer exists."];

    $s = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, image) VALUES (?,?,?,?)");
    $s->bind_param("iiss", $senderId, $receiverId, $message, $image);
    $s->execute();
    $id = $s->insert_id;
    $s->close();

    // silently does nothing if the WebSocket server isn't running (Chat.php then polls)
    bc_realtime_publish([$receiverId, $senderId], ["type" => "message", "id" => $id, "from" => $senderId, "to" => $receiverId]);
    return ['success' => true, 'id' => $id];
}

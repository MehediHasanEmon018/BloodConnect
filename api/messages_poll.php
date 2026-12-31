<?php
// Lightweight polling endpoint for Chat.php.
//   GET userId   = the person whose conversation is open (optional)
//   GET after_id = id of the newest message the browser already has (default 0)
// Returns only messages newer than after_id (both directions), plus the id of the
// newest message anyone has sent to me, so the page knows when to refresh the chat list.
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
if (!isLoggedIn()) { http_response_code(401); exit(json_encode(["success" => false])); }

$myId = (int)$_SESSION['user_id'];
session_write_close();   // don't hold the session lock while polling

$otherId = (int)($_GET['userId'] ?? 0);
$afterId = max(0, (int)($_GET['after_id'] ?? 0));

$out = ["success" => true, "userId" => $otherId, "messages" => []];

if ($otherId) {
    $stmt = $conn->prepare(
        "SELECT id, sender_id AS senderId, receiver_id AS receiverId, message, image, created_at AS time
         FROM messages
         WHERE id > ? AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
         ORDER BY id ASC
         LIMIT 100"
    );
    $stmt->bind_param("iiiii", $afterId, $myId, $otherId, $otherId, $myId);
    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    bc_media_rows($messages, ['image' => '']);
    $out["messages"] = $messages;

    // the chat is open on screen, so what we just returned counts as read
    $maxIncoming = 0;
    foreach ($messages as $m) {
        if ((int)$m['senderId'] === $otherId && (int)$m['id'] > $maxIncoming) $maxIncoming = (int)$m['id'];
    }
    if ($maxIncoming > 0) {
        $rd = $conn->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0 AND id <= ?");
        $rd->bind_param("iii", $otherId, $myId, $maxIncoming);
        $rd->execute();
        $rd->close();
    }
}

$l = $conn->prepare("SELECT COALESCE(MAX(id), 0) FROM messages WHERE receiver_id = ?");
$l->bind_param("i", $myId);
$l->execute();
$out["latestIncoming"] = (int)$l->get_result()->fetch_row()[0];
$l->close();

echo json_encode($out);

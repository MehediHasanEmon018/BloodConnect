<?php
/**
 * BloodConnect real-time chat server (Ratchet / ReactPHP).
 *
 *   composer install          (once, in the project root)
 *   php realtime/server.php   (keep it running: terminal, NSSM service on Windows, systemd/supervisor on Linux)
 *
 * Two listeners on one event loop:
 *   - ws://0.0.0.0:WS_PORT            browsers connect here with a signed token from api/ws_token.php
 *   - tcp://127.0.0.1:WS_INTERNAL_PORT  PHP requests (api/messages_send.php) push signed events here
 *
 * Messages are still stored through the normal HTTP API (validation, uploads, CSRF);
 * the socket only tells the right browsers "something new arrived" instantly.
 * InfinityFree cannot run long-lived processes: there Chat.php keeps using polling.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

define('BC_INSTALLING', true);                 // no automatic DB connection: not needed here
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/security.php';

$autoload = getenv('BC_VENDOR_AUTOLOAD') ?: dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Ratchet is not installed. Run `composer install` in " . dirname(__DIR__) . " first.\n");
    exit(1);
}
require $autoload;

use Ratchet\ConnectionInterface;
use Ratchet\MessageComponentInterface;
use Ratchet\Http\HttpServer;
use Ratchet\Server\IoServer;
use Ratchet\WebSocket\WsServer;
use React\EventLoop\Loop;
use React\Socket\SocketServer;

final class BloodConnectChatHub implements MessageComponentInterface
{
    /** @var SplObjectStorage<ConnectionInterface,int> connection => user id */
    private SplObjectStorage $users;
    /** @var array<int, array<int, ConnectionInterface>> user id => [object id => connection] */
    private array $byUser = [];

    public function __construct() { $this->users = new SplObjectStorage(); }

    public function onOpen(ConnectionInterface $conn): void
    {
        $query = [];
        parse_str($conn->httpRequest->getUri()->getQuery(), $query);
        $claims = bc_verify_token((string)($query['token'] ?? ''));
        if (!$claims || ($claims['purpose'] ?? '') !== 'ws' || empty($claims['uid'])) {
            $conn->send(json_encode(['type' => 'error', 'message' => 'unauthorized']));
            $conn->close();
            return;
        }
        $uid = (int)$claims['uid'];
        $this->users[$conn] = $uid;
        $this->byUser[$uid][spl_object_id($conn)] = $conn;
        $conn->send(json_encode(['type' => 'hello', 'uid' => $uid]));
        self::log("open  uid=$uid (" . $this->count() . " connections)");
    }

    public function onMessage(ConnectionInterface $from, $msg): void
    {
        // Clients only send keep-alive pings; chat messages go through the HTTP API.
        $data = json_decode((string)$msg, true);
        if (($data['type'] ?? '') === 'ping') $from->send('{"type":"pong"}');
    }

    public function onClose(ConnectionInterface $conn): void
    {
        if (!$this->users->contains($conn)) return;
        $uid = $this->users[$conn];
        unset($this->byUser[$uid][spl_object_id($conn)]);
        if (empty($this->byUser[$uid])) unset($this->byUser[$uid]);
        $this->users->detach($conn);
        self::log("close uid=$uid (" . $this->count() . " connections)");
    }

    public function onError(ConnectionInterface $conn, \Exception $e): void
    {
        self::log('error: ' . $e->getMessage());
        $conn->close();
    }

    /** Deliver an event to every open tab of the given users. */
    public function push(array $userIds, array $payload): int
    {
        $json = json_encode($payload);
        $n = 0;
        foreach ($userIds as $uid) {
            foreach ($this->byUser[(int)$uid] ?? [] as $c) { $c->send($json); $n++; }
        }
        return $n;
    }

    public function count(): int { return count($this->users); }

    public static function log(string $m): void { echo '[' . date('H:i:s') . "] $m\n"; }
}

/** Validate one line from the internal channel (see bc_realtime_frame()). */
function bc_realtime_parse_frame(string $line): ?array
{
    $outer = json_decode($line, true);
    if (!is_array($outer) || !isset($outer['body'], $outer['sig'])) return null;
    if (!hash_equals(hash_hmac('sha256', (string)$outer['body'], bc_app_secret()), (string)$outer['sig'])) return null;
    $inner = json_decode((string)$outer['body'], true);
    if (!is_array($inner) || abs(time() - (int)($inner['ts'] ?? 0)) > 60) return null;   // no replays of old frames
    return $inner;
}

$hub  = new BloodConnectChatHub();
$loop = Loop::get();

// ---- public WebSocket listener ----
$ws = new WsServer($hub);
$ws->enableKeepAlive($loop, 30);                 // ping idle clients, drop dead ones
$wsSocket = new SocketServer(WS_BIND . ':' . WS_PORT, [], $loop);
new IoServer(new HttpServer($ws), $wsSocket, $loop);

// ---- internal push channel (localhost only) ----
$internal = new SocketServer(WS_INTERNAL_HOST . ':' . WS_INTERNAL_PORT, [], $loop);
$internal->on('connection', function (React\Socket\ConnectionInterface $c) use ($hub) {
    $buffer = '';
    $c->on('data', function ($chunk) use (&$buffer, $c, $hub) {
        $buffer .= $chunk;
        if (strlen($buffer) > 65536) { $c->close(); return; }
        while (($pos = strpos($buffer, "\n")) !== false) {
            $line = substr($buffer, 0, $pos);
            $buffer = substr($buffer, $pos + 1);
            $frame = bc_realtime_parse_frame($line);
            if (!$frame) { BloodConnectChatHub::log('rejected internal frame'); continue; }
            $n = $hub->push((array)($frame['users'] ?? []), (array)($frame['payload'] ?? []));
            BloodConnectChatHub::log('event ' . ($frame['payload']['type'] ?? '?') . " -> $n tab(s)");
        }
    });
});

BloodConnectChatHub::log('BloodConnect realtime: ws://' . WS_BIND . ':' . WS_PORT . '  (internal ' . WS_INTERNAL_HOST . ':' . WS_INTERNAL_PORT . ')');
$loop->run();

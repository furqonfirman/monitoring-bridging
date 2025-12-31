<?php
require 'vendor/autoload.php';

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;

class MonitorServer implements MessageComponentInterface {
    protected $clients;
    protected $maxClients = 100;

    public function __construct() {
        $this->clients = new \SplObjectStorage;
        echo "🚀 WebSocket BPJS Monitoring Server aktif di port 8080\n";
    }

    public function onOpen(ConnectionInterface $conn) {
        if (count($this->clients) >= $this->maxClients) {
            echo "⚠️ Client baru ditolak (penuh): {$conn->resourceId}\n";
            $conn->close();
            return;
        }

        $this->clients->attach($conn);
        echo "🟢 Client #{$conn->resourceId} terhubung (" . count($this->clients) . " aktif)\n";
    }

    public function onMessage(ConnectionInterface $from, $msg) {
        $data = json_decode($msg, true);
        if (!$data) {
            echo "⚠️ Format pesan tidak valid dari #{$from->resourceId}\n";
            return;
        }

        echo "📩 Data dari #{$from->resourceId}: {$data['api']} - {$data['name']} ({$data['status']})\n";

        foreach ($this->clients as $client) {
            if ($from !== $client) {
                $client->send($msg);
            }
        }
    }

    public function onClose(ConnectionInterface $conn) {
        $this->clients->detach($conn);
        echo "🔴 Client #{$conn->resourceId} keluar (" . count($this->clients) . " tersisa)\n";
    }

    public function onError(ConnectionInterface $conn, \Exception $e) {
        echo "⚠️ Error WS: {$e->getMessage()}\n";
        $conn->close();
    }
}

$server = Ratchet\Server\IoServer::factory(
    new Ratchet\Http\HttpServer(
        new Ratchet\WebSocket\WsServer(new MonitorServer())
    ),
    8080,
    '0.0.0.0' 
);

$server->run();

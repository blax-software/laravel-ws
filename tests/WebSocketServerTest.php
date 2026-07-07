<?php

declare(strict_types=1);

namespace Blax\Ws\Tests;

use Blax\Ws\Handlers\EchoHandler;
use Blax\Ws\WebSocketServer;
use PHPUnit\Framework\TestCase;
use React\EventLoop\StreamSelectLoop;
use React\Socket\ConnectionInterface;
use React\Socket\Connector;

/**
 * Drives the server with a hand-rolled minimal RFC6455 client (raw upgrade
 * request + a masked text frame), decoding the server's unmasked echo frame off
 * the wire. This proves the real handshake + frame decode (client masks) + frame
 * encode (server echoes) without depending on a WS client library.
 */
final class WebSocketServerTest extends TestCase
{
    public function test_echo_round_trip_over_a_real_websocket(): void
    {
        $loop = new StreamSelectLoop;

        $server = new WebSocketServer('127.0.0.1', 0, new EchoHandler);
        $server->boot($loop);

        $address = $server->address();
        $this->assertNotNull($address, 'server should be bound after boot');
        $port = (int) parse_url($address, PHP_URL_PORT);

        $handshakeOk = false;
        $received = null;

        (new Connector([], $loop))
            ->connect("127.0.0.1:{$port}")
            ->then(function (ConnectionInterface $conn) use (&$handshakeOk, &$received, $loop) {
                $buffer = '';
                $upgraded = false;

                $conn->on('data', function ($data) use (&$buffer, &$upgraded, &$handshakeOk, &$received, $conn, $loop) {
                    $buffer .= $data;

                    if (! $upgraded) {
                        $end = strpos($buffer, "\r\n\r\n");
                        if ($end === false) {
                            return; // wait for the full 101 response
                        }
                        $handshakeOk = str_contains(substr($buffer, 0, $end), ' 101 ');
                        $buffer = substr($buffer, $end + 4);
                        $upgraded = true;

                        if (! $handshakeOk) {
                            $loop->stop();

                            return;
                        }

                        $conn->write(self::maskedTextFrame('hello-ws'));
                    }

                    $decoded = self::decodeServerTextFrame($buffer);
                    if ($decoded !== null) {
                        $received = $decoded;
                        $conn->close();
                        $loop->stop();
                    }
                });

                $key = base64_encode(random_bytes(16));
                $conn->write(
                    "GET / HTTP/1.1\r\n".
                    "Host: 127.0.0.1\r\n".
                    "Upgrade: websocket\r\n".
                    "Connection: Upgrade\r\n".
                    "Sec-WebSocket-Key: {$key}\r\n".
                    "Sec-WebSocket-Version: 13\r\n\r\n"
                );
            });

        $loop->addTimer(3.0, fn () => $loop->stop());
        $loop->run();
        $server->shutdown();

        $this->assertTrue($handshakeOk, 'server should return a 101 upgrade');
        $this->assertSame('hello-ws', $received);
    }

    /** Client->server text frame, masked as RFC6455 requires (payload < 126 bytes). */
    private static function maskedTextFrame(string $payload): string
    {
        $frame = chr(0x81);                         // FIN + text opcode
        $frame .= chr(0x80 | strlen($payload));     // mask bit + 7-bit length
        $mask = random_bytes(4);
        $frame .= $mask;
        for ($i = 0, $n = strlen($payload); $i < $n; $i++) {
            $frame .= chr(ord($payload[$i]) ^ ord($mask[$i % 4]));
        }

        return $frame;
    }

    /** Decode one unmasked server->client text frame (payload < 126 bytes), or null if incomplete. */
    private static function decodeServerTextFrame(string $data): ?string
    {
        if (strlen($data) < 2) {
            return null;
        }
        $length = ord($data[1]) & 0x7F;
        if ($length >= 126 || strlen($data) < 2 + $length) {
            return null;
        }

        return substr($data, 2, $length);
    }
}

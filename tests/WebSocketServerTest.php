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
 * request + a masked frame), decoding the server's unmasked echo frame off the
 * wire. Proves the real handshake + frame decode (client masks) + frame encode
 * (server echoes), for both text and binary, without a WS client library.
 */
final class WebSocketServerTest extends TestCase
{
    public function test_echo_round_trip_over_a_real_websocket(): void
    {
        ['ok' => $ok, 'payload' => $received] = $this->echoRoundTrip(self::maskedFrame('hello-ws', 0x81));

        $this->assertTrue($ok, 'server should return a 101 upgrade');
        $this->assertSame('hello-ws', $received);
    }

    public function test_binary_round_trip_over_a_real_websocket(): void
    {
        $bytes = "\x00\x01\x02audio-chunk\xff\xfe";

        ['ok' => $ok, 'payload' => $received] = $this->echoRoundTrip(self::maskedFrame($bytes, 0x82));

        $this->assertTrue($ok, 'server should return a 101 upgrade');
        $this->assertSame($bytes, $received, 'binary payload should round-trip byte-for-byte');
    }

    /**
     * @return array{ok:bool,payload:?string}
     */
    private function echoRoundTrip(string $clientFrame): array
    {
        $loop = new StreamSelectLoop;

        $server = new WebSocketServer('127.0.0.1', 0, new EchoHandler);
        $server->boot($loop);
        $port = (int) parse_url((string) $server->address(), PHP_URL_PORT);

        $ok = false;
        $received = null;

        (new Connector([], $loop))
            ->connect("127.0.0.1:{$port}")
            ->then(function (ConnectionInterface $conn) use (&$ok, &$received, $loop, $clientFrame) {
                $buffer = '';
                $upgraded = false;

                $conn->on('data', function ($data) use (&$buffer, &$upgraded, &$ok, &$received, $conn, $loop, $clientFrame) {
                    $buffer .= $data;

                    if (! $upgraded) {
                        $end = strpos($buffer, "\r\n\r\n");
                        if ($end === false) {
                            return;
                        }
                        $ok = str_contains(substr($buffer, 0, $end), ' 101 ');
                        $buffer = substr($buffer, $end + 4);
                        $upgraded = true;

                        if (! $ok) {
                            $loop->stop();

                            return;
                        }

                        $conn->write($clientFrame);
                    }

                    $decoded = self::decodeServerFrame($buffer);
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

        return ['ok' => $ok, 'payload' => $received];
    }

    /** A masked client frame (payload < 126 bytes). $opcodeByte: 0x81 text, 0x82 binary. */
    private static function maskedFrame(string $payload, int $opcodeByte): string
    {
        $frame = chr($opcodeByte);
        $frame .= chr(0x80 | strlen($payload)); // mask bit + 7-bit length
        $mask = random_bytes(4);
        $frame .= $mask;
        for ($i = 0, $n = strlen($payload); $i < $n; $i++) {
            $frame .= chr(ord($payload[$i]) ^ ord($mask[$i % 4]));
        }

        return $frame;
    }

    /** Decode one unmasked server->client frame (payload < 126 bytes), or null if incomplete. */
    private static function decodeServerFrame(string $data): ?string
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

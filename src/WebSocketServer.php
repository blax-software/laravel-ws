<?php

declare(strict_types=1);

namespace Blax\Ws;

use Blax\ReactPhpKernel\Contracts\Server;
use Blax\ReactPhpKernel\Server\SocketServerFactory;
use Blax\ReactPhpKernel\Support\ConnectionRegistry;
use Blax\Ws\Contracts\MessageHandler;
use GuzzleHttp\Psr7\Message as Psr7Message;
use Ratchet\RFC6455\Handshake\RequestVerifier;
use Ratchet\RFC6455\Handshake\ServerNegotiator;
use Ratchet\RFC6455\Messaging\CloseFrameChecker;
use Ratchet\RFC6455\Messaging\Frame;
use Ratchet\RFC6455\Messaging\FrameInterface;
use Ratchet\RFC6455\Messaging\MessageBuffer;
use Ratchet\RFC6455\Messaging\MessageInterface;
use React\EventLoop\LoopInterface;
use React\Socket\ConnectionInterface;
use React\Socket\SocketServer;

/**
 * A WebSocket server that attaches to the shared ReactPHP Kernel.
 *
 * It owns the RFC6455 transport — the HTTP upgrade handshake (via
 * ratchet/rfc6455's ServerNegotiator) and frame decode/encode (MessageBuffer /
 * Frame) — and delegates the meaning of messages to a MessageHandler. Every
 * live connection is tracked in the kernel's ConnectionRegistry, so global
 * presence + broadcast come for free.
 *
 * This is the clean, kernel-native rebuild the current blax-software/laravel-websockets
 * will be moved onto; that package is intentionally left untouched.
 */
final class WebSocketServer implements Server
{
    private ?SocketServer $socket = null;

    private ServerNegotiator $negotiator;

    private ConnectionRegistry $connections;

    private int $sequence = 0;

    /**
     * @param  array<string,mixed>  $tls  ReactPHP TLS context, or [] for plain (ws://)
     */
    public function __construct(
        private string $host,
        private int $port,
        private MessageHandler $handler,
        private array $tls = [],
    ) {
        $this->negotiator = new ServerNegotiator(new RequestVerifier);
        $this->connections = new ConnectionRegistry;
    }

    public function name(): string
    {
        return 'websocket';
    }

    /** The bound listen address (e.g. "tcp://127.0.0.1:54321"), or null before boot. */
    public function address(): ?string
    {
        return $this->socket?->getAddress();
    }

    /** All currently-connected clients — global presence / broadcast. */
    public function connections(): ConnectionRegistry
    {
        return $this->connections;
    }

    /** Send a message to every connected client. */
    public function broadcast(string $message): void
    {
        $this->connections->each(fn (Connection $c) => $c->send($message));
    }

    public function boot(LoopInterface $loop): void
    {
        $this->socket = SocketServerFactory::create("{$this->host}:{$this->port}", $loop, $this->tls);
        $this->socket->on('connection', fn (ConnectionInterface $conn) => $this->onTcpConnection($conn));
    }

    public function shutdown(): void
    {
        $this->connections->clear();
        $this->socket?->close();
        $this->socket = null;
    }

    private function onTcpConnection(ConnectionInterface $conn): void
    {
        $handshakeBuffer = '';
        $handshaken = false;
        $buffer = null;      // MessageBuffer once upgraded
        $connection = null;  // Blax\Ws\Connection once upgraded

        $conn->on('data', function ($data) use (&$handshakeBuffer, &$handshaken, &$buffer, &$connection, $conn) {
            if (! $handshaken) {
                $handshakeBuffer .= $data;
                $end = strpos($handshakeBuffer, "\r\n\r\n");
                if ($end === false) {
                    return; // wait for the full request headers
                }

                $rawHeaders = substr($handshakeBuffer, 0, $end + 4);
                $rest = substr($handshakeBuffer, $end + 4);

                try {
                    $response = $this->negotiator->handshake(Psr7Message::parseRequest($rawHeaders));
                } catch (\Throwable) {
                    $conn->end();

                    return;
                }

                $conn->write(Psr7Message::toString($response));

                if ($response->getStatusCode() !== 101) {
                    $conn->end();

                    return;
                }

                $handshaken = true;
                $connection = new Connection((string) (++$this->sequence), $conn);
                $buffer = $this->makeMessageBuffer($conn, $connection);

                $this->connections->add($connection->id(), $connection);
                $this->safely(fn () => $this->handler->onOpen($connection));

                if ($rest !== '') {
                    $buffer->onData($rest);
                }

                return;
            }

            $buffer->onData($data);
        });

        $conn->on('close', function () use (&$connection) {
            if ($connection !== null) {
                $this->connections->remove($connection->id());
                $this->safely(fn () => $this->handler->onClose($connection));
            }
        });
    }

    private function makeMessageBuffer(ConnectionInterface $conn, Connection $connection): MessageBuffer
    {
        return new MessageBuffer(
            new CloseFrameChecker,
            function (MessageInterface $message) use ($connection) {
                $isBinary = $message->getOpcode() === Frame::OP_BINARY;
                $payload = $message->getPayload();
                $this->safely(fn () => $isBinary
                    ? $this->handler->onBinary($connection, $payload)
                    : $this->handler->onMessage($connection, $payload));
            },
            function (FrameInterface $frame) use ($conn) {
                switch ($frame->getOpcode()) {
                    case Frame::OP_PING:
                        $conn->write((new Frame($frame->getPayload(), true, Frame::OP_PONG))->getContents());
                        break;
                    case Frame::OP_CLOSE:
                        $conn->end((new Frame($frame->getPayload(), true, Frame::OP_CLOSE))->getContents());
                        break;
                }
            },
            true, // expectMask: client-to-server frames MUST be masked
        );
    }

    /** Run a handler callback without letting one bad message tear the server down. */
    private function safely(callable $fn): void
    {
        try {
            $fn();
        } catch (\Throwable) {
            // A misbehaving handler must not crash the loop for every other client.
        }
    }
}

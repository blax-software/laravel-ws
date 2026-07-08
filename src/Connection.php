<?php

declare(strict_types=1);

namespace Blax\Ws;

use Blax\Ws\Contracts\Sendable;
use Ratchet\RFC6455\Messaging\Frame;
use React\Socket\ConnectionInterface;

/**
 * A live WebSocket connection: wraps the raw ReactPHP socket and encodes an
 * outgoing text message as an RFC6455 frame. `$meta` is a free per-connection
 * bag for app state (authenticated user, subscribed channels, ...).
 */
final class Connection implements Sendable
{
    /** @var array<string,mixed> */
    public array $meta = [];

    public function __construct(
        private string $id,
        private ConnectionInterface $socket,
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function send(string $message): void
    {
        // Server-to-client frames are NOT masked (RFC6455 §5.1).
        $this->socket->write((new Frame($message, true, Frame::OP_TEXT))->getContents());
    }

    public function sendBinary(string $bytes): void
    {
        $this->socket->write((new Frame($bytes, true, Frame::OP_BINARY))->getContents());
    }

    public function close(): void
    {
        $this->socket->close();
    }
}

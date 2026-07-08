<?php

declare(strict_types=1);

namespace Blax\Ws\Contracts;

/**
 * The minimal surface a WebSocket connection exposes to handlers and the channel
 * hub. Kept tiny (and separate from the concrete `Connection`) so pub/sub and
 * message-routing logic is unit-testable with a fake, no real socket required.
 */
interface Sendable
{
    /** Stable per-connection id. */
    public function id(): string;

    /** Send a text message to this client. */
    public function send(string $message): void;

    /** Send a binary message to this client (audio chunks, protobuf, ...). */
    public function sendBinary(string $bytes): void;

    /** Close the connection. */
    public function close(): void;
}

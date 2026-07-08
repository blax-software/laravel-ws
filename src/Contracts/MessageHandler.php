<?php

declare(strict_types=1);

namespace Blax\Ws\Contracts;

/**
 * The application's WebSocket behaviour. The WebSocketServer owns the RFC6455
 * transport (handshake + framing) and calls these lifecycle hooks; the handler
 * owns what the messages MEAN.
 */
interface MessageHandler
{
    public function onOpen(Sendable $connection): void;

    public function onMessage(Sendable $connection, string $payload): void;

    /** A binary frame arrived (e.g. streamed audio for recording). */
    public function onBinary(Sendable $connection, string $payload): void;

    public function onClose(Sendable $connection): void;
}

<?php

declare(strict_types=1);

namespace Blax\Ws\Handlers;

use Blax\Ws\Contracts\MessageHandler;
use Blax\Ws\Contracts\Sendable;

/** The simplest possible handler — echoes every message back. Handy for smoke tests. */
final class EchoHandler implements MessageHandler
{
    public function onOpen(Sendable $connection): void {}

    public function onMessage(Sendable $connection, string $payload): void
    {
        $connection->send($payload);
    }

    public function onBinary(Sendable $connection, string $payload): void
    {
        $connection->sendBinary($payload);
    }

    public function onClose(Sendable $connection): void {}
}

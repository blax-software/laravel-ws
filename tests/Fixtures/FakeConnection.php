<?php

declare(strict_types=1);

namespace Blax\Ws\Tests\Fixtures;

use Blax\Ws\Contracts\Sendable;

/** A Sendable double that records everything sent, so hub/handler logic is unit-testable. */
final class FakeConnection implements Sendable
{
    /** @var array<int,string> */
    public array $sent = [];

    /** @var array<int,string> */
    public array $sentBinary = [];

    public bool $closed = false;

    public function __construct(private string $id) {}

    public function id(): string
    {
        return $this->id;
    }

    public function send(string $message): void
    {
        $this->sent[] = $message;
    }

    public function sendBinary(string $bytes): void
    {
        $this->sentBinary[] = $bytes;
    }

    public function close(): void
    {
        $this->closed = true;
    }

    /** Decode the most recent sent message as JSON. */
    public function lastJson(): array
    {
        $last = end($this->sent);

        return $last === false ? [] : (json_decode($last, true) ?? []);
    }

    /** @return array<int,array<string,mixed>> every sent message decoded as JSON */
    public function jsonMessages(): array
    {
        return array_map(fn ($s) => json_decode($s, true) ?? [], $this->sent);
    }
}

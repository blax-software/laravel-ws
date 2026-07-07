<?php

declare(strict_types=1);

namespace Blax\Ws\Channels;

use Blax\Ws\Contracts\Sendable;

/**
 * In-memory publish/subscribe over named channels. Transport-agnostic (keyed on
 * Sendable ids), so it is fully unit-testable with fake connections.
 */
final class ChannelHub
{
    /** @var array<string,array<string,Sendable>> channel => [connId => Sendable] */
    private array $channels = [];

    public function subscribe(string $channel, Sendable $connection): void
    {
        $this->channels[$channel][$connection->id()] = $connection;
    }

    public function unsubscribe(string $channel, Sendable $connection): void
    {
        unset($this->channels[$channel][$connection->id()]);
        $this->pruneIfEmpty($channel);
    }

    /** Drop a connection from every channel (on disconnect). */
    public function forget(Sendable $connection): void
    {
        foreach (array_keys($this->channels) as $channel) {
            unset($this->channels[$channel][$connection->id()]);
            $this->pruneIfEmpty($channel);
        }
    }

    /** Send $message to every subscriber of $channel; returns how many were reached. */
    public function publish(string $channel, string $message): int
    {
        $reached = 0;
        foreach ($this->channels[$channel] ?? [] as $connection) {
            $connection->send($message);
            $reached++;
        }

        return $reached;
    }

    public function isSubscribed(string $channel, Sendable $connection): bool
    {
        return isset($this->channels[$channel][$connection->id()]);
    }

    /** @return array<int,string> */
    public function channels(): array
    {
        return array_keys($this->channels);
    }

    /** @return array<int,Sendable> */
    public function members(string $channel): array
    {
        return array_values($this->channels[$channel] ?? []);
    }

    public function count(string $channel): int
    {
        return count($this->channels[$channel] ?? []);
    }

    private function pruneIfEmpty(string $channel): void
    {
        if (empty($this->channels[$channel])) {
            unset($this->channels[$channel]);
        }
    }
}

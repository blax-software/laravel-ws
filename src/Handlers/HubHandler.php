<?php

declare(strict_types=1);

namespace Blax\Ws\Handlers;

use Blax\Ws\Channels\ChannelHub;
use Blax\Ws\Contracts\MessageHandler;
use Blax\Ws\Contracts\Sendable;

/**
 * A ready-made pub/sub handler over the ChannelHub. Clients speak JSON:
 *
 *   { "action": "subscribe",   "channel": "news" }
 *   { "action": "unsubscribe", "channel": "news" }
 *   { "action": "publish",     "channel": "news", "data": { ... } }
 *
 * Subscribers receive { "type": "message", "channel": "news", "data": { ... } }.
 */
final class HubHandler implements MessageHandler
{
    public function __construct(private ChannelHub $hub = new ChannelHub) {}

    public function hub(): ChannelHub
    {
        return $this->hub;
    }

    public function onOpen(Sendable $connection): void {}

    public function onMessage(Sendable $connection, string $payload): void
    {
        $message = json_decode($payload, true);
        if (! is_array($message)) {
            $connection->send($this->error('invalid json'));

            return;
        }

        $channel = (string) ($message['channel'] ?? '');

        switch ((string) ($message['action'] ?? '')) {
            case 'subscribe':
                if ($channel === '') {
                    $connection->send($this->error('missing channel'));

                    return;
                }
                $this->hub->subscribe($channel, $connection);
                $connection->send((string) json_encode(['type' => 'subscribed', 'channel' => $channel]));
                break;

            case 'unsubscribe':
                $this->hub->unsubscribe($channel, $connection);
                $connection->send((string) json_encode(['type' => 'unsubscribed', 'channel' => $channel]));
                break;

            case 'publish':
                if ($channel === '') {
                    $connection->send($this->error('missing channel'));

                    return;
                }
                $reached = $this->hub->publish($channel, (string) json_encode([
                    'type' => 'message',
                    'channel' => $channel,
                    'data' => $message['data'] ?? null,
                ]));
                $connection->send((string) json_encode(['type' => 'published', 'channel' => $channel, 'reached' => $reached]));
                break;

            default:
                $connection->send($this->error('unknown action'));
        }
    }

    public function onBinary(Sendable $connection, string $payload): void
    {
        // The hub is a text/JSON protocol; binary frames are ignored here.
    }

    public function onClose(Sendable $connection): void
    {
        $this->hub->forget($connection);
    }

    private function error(string $error): string
    {
        return (string) json_encode(['type' => 'error', 'error' => $error]);
    }
}

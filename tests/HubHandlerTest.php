<?php

declare(strict_types=1);

namespace Blax\Ws\Tests;

use Blax\Ws\Handlers\HubHandler;
use Blax\Ws\Tests\Fixtures\FakeConnection;
use PHPUnit\Framework\TestCase;

final class HubHandlerTest extends TestCase
{
    public function test_subscribe_then_publish_broadcasts_to_subscribers(): void
    {
        $handler = new HubHandler;
        $a = new FakeConnection('a');
        $b = new FakeConnection('b');

        $handler->onMessage($a, (string) json_encode(['action' => 'subscribe', 'channel' => 'news']));
        $handler->onMessage($b, (string) json_encode(['action' => 'subscribe', 'channel' => 'news']));
        $this->assertSame('subscribed', $a->lastJson()['type']);

        $handler->onMessage($b, (string) json_encode(['action' => 'publish', 'channel' => 'news', 'data' => ['x' => 1]]));

        $delivered = array_values(array_filter($a->jsonMessages(), fn ($m) => ($m['type'] ?? '') === 'message'));
        $this->assertCount(1, $delivered);
        $this->assertSame('news', $delivered[0]['channel']);
        $this->assertSame(['x' => 1], $delivered[0]['data']);

        $this->assertSame('published', $b->lastJson()['type']);
        $this->assertSame(2, $b->lastJson()['reached']);
    }

    public function test_invalid_json_is_an_error(): void
    {
        $a = new FakeConnection('a');
        (new HubHandler)->onMessage($a, 'not json');

        $this->assertSame('error', $a->lastJson()['type']);
    }

    public function test_unknown_action_is_an_error(): void
    {
        $a = new FakeConnection('a');
        (new HubHandler)->onMessage($a, (string) json_encode(['action' => 'wat']));

        $this->assertSame('error', $a->lastJson()['type']);
    }

    public function test_subscribe_without_channel_is_an_error(): void
    {
        $a = new FakeConnection('a');
        (new HubHandler)->onMessage($a, (string) json_encode(['action' => 'subscribe']));

        $this->assertSame('error', $a->lastJson()['type']);
    }

    public function test_onclose_forgets_the_connection(): void
    {
        $handler = new HubHandler;
        $a = new FakeConnection('a');

        $handler->onMessage($a, (string) json_encode(['action' => 'subscribe', 'channel' => 'news']));
        $handler->onClose($a);

        $this->assertFalse($handler->hub()->isSubscribed('news', $a));
    }
}

<?php

declare(strict_types=1);

namespace Blax\Ws\Tests;

use Blax\Ws\Channels\ChannelHub;
use Blax\Ws\Tests\Fixtures\FakeConnection;
use PHPUnit\Framework\TestCase;

final class ChannelHubTest extends TestCase
{
    public function test_publish_reaches_only_subscribers(): void
    {
        $hub = new ChannelHub;
        $a = new FakeConnection('a');
        $b = new FakeConnection('b');
        $c = new FakeConnection('c');

        $hub->subscribe('news', $a);
        $hub->subscribe('news', $b);

        $reached = $hub->publish('news', 'hello');

        $this->assertSame(2, $reached);
        $this->assertSame(['hello'], $a->sent);
        $this->assertSame(['hello'], $b->sent);
        $this->assertSame([], $c->sent);
    }

    public function test_unsubscribe_and_forget(): void
    {
        $hub = new ChannelHub;
        $a = new FakeConnection('a');

        $hub->subscribe('x', $a);
        $hub->subscribe('y', $a);

        $hub->unsubscribe('x', $a);
        $this->assertFalse($hub->isSubscribed('x', $a));
        $this->assertTrue($hub->isSubscribed('y', $a));

        $hub->forget($a);
        $this->assertSame([], $hub->channels());
    }

    public function test_publish_to_an_empty_channel_reaches_nobody(): void
    {
        $this->assertSame(0, (new ChannelHub)->publish('void', 'x'));
    }

    public function test_count_and_members(): void
    {
        $hub = new ChannelHub;
        $hub->subscribe('c', new FakeConnection('a'));
        $hub->subscribe('c', new FakeConnection('b'));

        $this->assertSame(2, $hub->count('c'));
        $this->assertCount(2, $hub->members('c'));
    }
}

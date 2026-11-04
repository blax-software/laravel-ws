[![Blax Software OSS](https://raw.githubusercontent.com/blax-software/laravel-workkit/master/art/oss-initiative-banner.svg)](https://github.com/blax-software)

# Laravel WS

[![PHP Version](https://img.shields.io/badge/php-%5E8.1-blue?style=flat-square)](https://php.net)
[![Laravel](https://img.shields.io/badge/laravel-10.x--12.x-orange?style=flat-square)](https://laravel.com)
[![Built on](https://img.shields.io/badge/on-reactphp--kernel-4b275f?style=flat-square)](https://github.com/blax-software/reactphp-kernel)
[![Tests](https://img.shields.io/badge/tests-11%20passing-success?style=flat-square)](#testing)
[![Assertions](https://img.shields.io/badge/assertions-24-blue?style=flat-square)](#testing)
[![License](https://img.shields.io/badge/license-MIT-green?style=flat-square)](LICENSE)

A clean, kernel-native WebSocket server for Laravel: RFC6455 on the shared [`reactphp-kernel`](https://github.com/blax-software/reactphp-kernel) loop, message handlers, and channel pub/sub — the next-gen rebuild the current `laravel-websockets` will be moved onto.

## Features

- 🔌 **RFC6455 done right** — HTTP upgrade handshake + frame decode/encode via the battle-tested `ratchet/rfc6455`, no protocol reinvention
- 🧩 **On the shared kernel** — runs on `reactphp-kernel` alongside WebRTC signaling and anything else, one process and one loop
- 🎛️ **Tiny handler contract** — implement `onOpen` / `onMessage` / `onClose` and own what messages mean; the server owns the transport
- 📣 **Channel pub/sub** — a `ChannelHub` + ready-made `HubHandler` (subscribe / publish / unsubscribe over JSON)
- 🎧 **Binary frames** — `onBinary` + `sendBinary` for streaming audio/data (e.g. recording a call to the server)
- 📇 **Global presence** — every connection is tracked in the kernel's `ConnectionRegistry`, so `broadcast()` and counts are free
- 🧪 **Proven on the wire** — an echo round-trip is tested against a hand-rolled RFC6455 client (real handshake + masked frames)
- 🎯 **Swappable handler** — bind your own via `config('ws.handler')`; ships with `EchoHandler` and `HubHandler`

## Installation

```bash
composer require blax-software/laravel-ws
php artisan vendor:publish --tag="ws-config"
```

It depends on [`blax-software/reactphp-kernel`](https://github.com/blax-software/reactphp-kernel), resolved from git.blax.at via the `repositories` entry in `composer.json`.

## Quick Start

```bash
php artisan ws:serve
```

The default `EchoHandler` echoes every message. Point a browser at it:

```js
const ws = new WebSocket('ws://127.0.0.1:8085')
ws.onmessage = (e) => console.log('echo:', e.data)
ws.onopen = () => ws.send('hello')
```

### Channel pub/sub

Set `WS_HANDLER="Blax\Ws\Handlers\HubHandler"` (or bind your own) and speak JSON:

```jsonc
{ "action": "subscribe",   "channel": "news" }              // -> { "type": "subscribed", "channel": "news" }
{ "action": "publish",     "channel": "news", "data": {} }  // -> subscribers get { "type": "message", ... }
{ "action": "unsubscribe", "channel": "news" }
```

### Your own handler

```php
use Blax\Ws\Contracts\MessageHandler;
use Blax\Ws\Contracts\Sendable;

final class ChatHandler implements MessageHandler
{
    public function onOpen(Sendable $connection): void
    {
        $connection->send('welcome');
    }

    public function onMessage(Sendable $connection, string $payload): void
    {
        // ... route, authorise, broadcast ...
    }

    public function onBinary(Sendable $connection, string $payload): void
    {
        // ... e.g. append streamed audio to a recording ...
    }

    public function onClose(Sendable $connection): void {}
}
```

## Configuration

`config/ws.php` covers the bind (`host`/`port`/`tls`) and the `handler` binding. Set the TLS entries for `wss://`.

## Status

**MVP.** The RFC6455 transport, handler contract, channel hub, and global presence are real and tested (incl. a live wire round-trip). It is the WebSocket half of the blax realtime stack and the target the in-use `laravel-websockets` will migrate onto — that package is intentionally left untouched.

## Testing

```bash
composer install
composer test
```

The hub/handler logic is unit-tested with fakes; a `WebSocketServer` test drives a real echo round-trip over a socket on the kernel loop.

## Maintainer

Maintained by [Blax Software](https://www.blax.at/laravel), a software practice in Austria. Bugs and pull requests go to this repository; for project work, write to office@blax.at.

## License

MIT. See [LICENSE](LICENSE).

## Star History

<a href="https://www.star-history.com/?repos=blax-software%2Flaravel-ws&type=date&legend=top-left">
 <picture>
   <source media="(prefers-color-scheme: dark)" srcset="https://api.star-history.com/chart?repos=blax-software/laravel-ws&type=date&theme=dark&legend=top-left" />
   <source media="(prefers-color-scheme: light)" srcset="https://api.star-history.com/chart?repos=blax-software/laravel-ws&type=date&legend=top-left" />
   <img alt="Star History Chart" src="https://api.star-history.com/chart?repos=blax-software/laravel-ws&type=date&legend=top-left" />
 </picture>
</a>

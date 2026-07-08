# Changelog

All notable changes to `blax-software/laravel-ws` are documented here. This
project adheres to [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and
Blax Software's backward-compatibility guarantee.

## [Unreleased]

### Added

- **Binary frames**: `MessageHandler::onBinary`, `Sendable::sendBinary` / `Connection::sendBinary`, and opcode routing in `WebSocketServer` (text vs binary). Enables streaming audio/data (e.g. server-side call recording). Round-trip tested.

- `WebSocketServer` (kernel `Contracts\Server`): RFC6455 handshake + framing via
  `ratchet/rfc6455`, connection tracking in the kernel `ConnectionRegistry`,
  `broadcast()`, graceful `shutdown()`.
- `Connection` (implements `Contracts\Sendable`) — wraps the socket, encodes text
  frames; `Contracts\MessageHandler` (onOpen/onMessage/onClose).
- `Channels\ChannelHub` + `Handlers\HubHandler` — JSON pub/sub (subscribe /
  publish / unsubscribe); `Handlers\EchoHandler`.
- `WsServiceProvider` + `config/ws.php` + the `ws:serve` command.
- Tests (10): ChannelHub + HubHandler units, and a real echo round-trip driven by
  a hand-rolled RFC6455 client (handshake + masked frames).

<?php

declare(strict_types=1);

namespace Blax\Ws\Console\Commands;

use Blax\ReactPhpKernel\Kernel;
use Blax\Ws\Contracts\MessageHandler;
use Blax\Ws\Handlers\EchoHandler;
use Blax\Ws\WebSocketServer;
use Illuminate\Console\Command;

class StartWsServer extends Command
{
    protected $signature = 'ws:serve {--host= : Bind host (defaults to config ws.host)} {--port= : Bind port (defaults to config ws.port)}';

    protected $description = 'Start the blax WebSocket server on the shared ReactPHP kernel.';

    public function handle(): int
    {
        $host = (string) ($this->option('host') ?: config('ws.host', '127.0.0.1'));
        $port = (int) ($this->option('port') ?: config('ws.port', 8085));

        $handler = app(config('ws.handler', EchoHandler::class));
        if (! $handler instanceof MessageHandler) {
            $this->error('Configured ws.handler is not a '.MessageHandler::class);

            return self::FAILURE;
        }

        $kernel = (new Kernel)->reapChildren();
        $kernel->register(new WebSocketServer($host, $port, $handler, (array) config('ws.tls', [])));

        $this->info("blax WebSocket server on {$host}:{$port} (handler: ".$handler::class.') — Ctrl-C to stop');

        $kernel->run();

        return self::SUCCESS;
    }
}

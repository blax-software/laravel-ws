<?php

declare(strict_types=1);

namespace Blax\Ws;

use Blax\Ws\Console\Commands\StartWsServer;
use Blax\Ws\Contracts\MessageHandler;
use Blax\Ws\Handlers\EchoHandler;
use Illuminate\Support\ServiceProvider;

class WsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ws.php', 'ws');

        $this->app->bind(MessageHandler::class, function ($app) {
            $class = (string) config('ws.handler', EchoHandler::class);

            return $app->make($class);
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/ws.php' => $this->app->configPath('ws.php'),
            ], 'ws-config');

            $this->commands([
                StartWsServer::class,
            ]);
        }
    }
}

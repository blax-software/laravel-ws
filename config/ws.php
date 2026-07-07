<?php

use Blax\Ws\Handlers\EchoHandler;

return [
    /*
    |--------------------------------------------------------------------------
    | Bind
    |--------------------------------------------------------------------------
    | Where the WebSocket server listens. Leave the TLS entries unset for ws://;
    | set them for wss://.
    */
    'host' => env('WS_HOST', '127.0.0.1'),
    'port' => (int) env('WS_PORT', 8085),

    'tls' => array_filter([
        'local_cert' => env('WS_TLS_CERT'),
        'local_pk' => env('WS_TLS_KEY'),
    ]),

    /*
    |--------------------------------------------------------------------------
    | Message handler
    |--------------------------------------------------------------------------
    | The Blax\Ws\Contracts\MessageHandler that decides what messages mean.
    | Ships with EchoHandler (smoke test) and Handlers\HubHandler (JSON pub/sub).
    */
    'handler' => env('WS_HANDLER', EchoHandler::class),
];

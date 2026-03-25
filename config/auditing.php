<?php

return [

    'user' => [
        'resolver' => OwenIt\Auditing\Resolvers\UserResolver::class,
        'model' => App\Models\User::class,
    ],

    'threshold' => env('AUDITING_THRESHOLD', 0),

    'except' => [
        'password',
        'password_confirmation',
        'remember_token',
        'verified',
        'activation_code',
        'reset_code',
        'reset_code_created_at',
        'updated_at',
    ],

    'audit' => [
        'enabled' => true,
        'driver' => 'database',
        'database' => env('DB_CONNECTION', 'mysql'),
        'table' => 'audit_logs',
        'model' => OwenIt\Auditing\Models\Audit::class,

        'scheduling' => false,
        'strategy' => OwenIt\Auditing\Resolvers\StrategyResolver::class,

        'transactions' => true,
        'chunks' => [
            'enabled' => true,
            'size' => 100,
        ],

        'default_batches' => 100,

        'mock' => false,

        'audit_remote_address_headers' => [
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR',
        ],
    ],

    'api' => [
        'enabled' => true,
    ],

    'console' => [
        'enabled' => true,
    ],

    'jobs' => [
        'enabled' => true,
        'queue' => env('AUDITING_QUEUE', 'default'),
        'connection' => env('AUDITING_QUEUE_CONNECTION'),
        'chain' => false,
    ],

    'events' => [
        'enabled' => true,
    ],

    'exceptions' => [
        'enabled' => true,
    ],

    'custom' => [
        'model' => null,
        'type' => null,
        'transformer' => null,
        'route' => null,
        'resolver' => null,
    ],

];

<?php

return [
    'connections' => [
        'default' => [
            'host' => env('RABBITMQ_HOST', 'rabbitmq'),
            'port' => (int) env('RABBITMQ_PORT', 5672),
            'user' => env('RABBITMQ_USER', 'notification'),
            'password' => env('RABBITMQ_PASSWORD', 'notification'),
            'vhost' => env('RABBITMQ_VHOST', '/'),
        ],
    ],
];

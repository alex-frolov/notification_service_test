<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Queue Connection Name
    |--------------------------------------------------------------------------
    |
    | Laravel's queue supports a variety of backends via a single, unified
    | API, giving you convenient access to each backend using identical
    | syntax for each. The default queue connection is defined below.
    |
    */

    'default' => env('QUEUE_CONNECTION', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Queue Connections
    |--------------------------------------------------------------------------
    |
    | Here you may configure the connection options for every queue backend
    | used by your application. An example configuration is provided for
    | each backend supported by Laravel. You're also free to add more.
    |
    | Drivers: "sync", "database", "beanstalkd", "sqs", "redis",
    |          "deferred", "background", "failover", "null"
    |
    */

    'connections' => [

        'sync' => [
            'driver' => 'sync',
        ],

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_QUEUE_CONNECTION'),
            'table' => env('DB_QUEUE_TABLE', 'jobs'),
            'queue' => env('DB_QUEUE', 'default'),
            'retry_after' => (int) env('DB_QUEUE_RETRY_AFTER', 90),
            'after_commit' => false,
        ],

        'beanstalkd' => [
            'driver' => 'beanstalkd',
            'host' => env('BEANSTALKD_QUEUE_HOST', 'localhost'),
            'queue' => env('BEANSTALKD_QUEUE', 'default'),
            'retry_after' => (int) env('BEANSTALKD_QUEUE_RETRY_AFTER', 90),
            'block_for' => 0,
            'after_commit' => false,
        ],

        'sqs' => [
            'driver' => 'sqs',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'prefix' => env('SQS_PREFIX', 'https://sqs.us-east-1.amazonaws.com/your-account-id'),
            'queue' => env('SQS_QUEUE', 'default'),
            'suffix' => env('SQS_SUFFIX'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'after_commit' => false,
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_QUEUE_CONNECTION', 'default'),
            'queue' => env('REDIS_QUEUE', 'default'),
            'retry_after' => (int) env('REDIS_QUEUE_RETRY_AFTER', 90),
            'block_for' => null,
            'after_commit' => false,
        ],

        'deferred' => [
            'driver' => 'deferred',
        ],

        'background' => [
            'driver' => 'background',
        ],

        'failover' => [
            'driver' => 'failover',
            'connections' => [
                'database',
                'deferred',
            ],
        ],

        'rabbitmq' => [
            'driver' => 'rabbitmq',
            'rabbit_connection' => env('LARAVEL_RABBIT_CONNECTION', 'default'),
            'queue' => env('RABBITMQ_QUEUE', 'default'),
            'exchange' => env('RABBITMQ_QUEUE_EXCHANGE', env('RABBITMQ_EXCHANGE', '')),
            'exchange_type' => env('RABBITMQ_QUEUE_EXCHANGE_TYPE', 'direct'),
            'routing_key' => env('RABBITMQ_QUEUE_ROUTING_KEY'),
            'declare' => (bool) env('RABBITMQ_QUEUE_DECLARE', true),
            'durable' => (bool) env('RABBITMQ_QUEUE_DURABLE', true),
            'exclusive' => (bool) env('RABBITMQ_QUEUE_EXCLUSIVE', false),
            'auto_delete' => (bool) env('RABBITMQ_QUEUE_AUTO_DELETE', false),
            'exchange_durable' => (bool) env('RABBITMQ_QUEUE_EXCHANGE_DURABLE', true),
            'exchange_auto_delete' => (bool) env('RABBITMQ_QUEUE_EXCHANGE_AUTO_DELETE', false),
            'queue_arguments' => [
                'x-max-priority' => 10,
                'x-dead-letter-exchange' => 'notifications.dlx',
                'x-dead-letter-routing-key' => 'notifications.failed',
            ],
            'exchange_arguments' => [],
            'delivery_mode' => (int) env('RABBITMQ_QUEUE_DELIVERY_MODE', 2),
            'mandatory' => (bool) env('RABBITMQ_QUEUE_MANDATORY', false),
            'wait_for_returns' => (bool) env('RABBITMQ_QUEUE_WAIT_FOR_RETURNS', false),
            'after_commit' => (bool) env('RABBITMQ_QUEUE_AFTER_COMMIT', false),
            'retry_after' => (int) env('RABBITMQ_RETRY_AFTER', 90),
            'block_for' => (float) env('RABBITMQ_QUEUE_BLOCK_FOR', 0),
            'headers' => [],
            'security' => [
                'sign_payloads' => (bool) env('RABBITMQ_QUEUE_SIGN_PAYLOADS', false),
                'verify_payload_signatures' => env('RABBITMQ_QUEUE_VERIFY_PAYLOAD_SIGNATURES') !== null
                    ? (bool) env('RABBITMQ_QUEUE_VERIFY_PAYLOAD_SIGNATURES')
                    : (bool) env('RABBITMQ_QUEUE_SIGN_PAYLOADS', false),
                'signing_key' => env('RABBITMQ_QUEUE_SIGNING_KEY', env('APP_KEY')),
                'invalid_signature_requeue' => (bool) env('RABBITMQ_QUEUE_INVALID_SIGNATURE_REQUEUE', false),
            ],
            'delay' => [
                'strategy' => env('RABBITMQ_QUEUE_DELAY_STRATEGY', 'ttl'),
                'queue_prefix' => env('RABBITMQ_QUEUE_DELAY_PREFIX', 'laravel.delay.'),
                'auto_delete' => (bool) env('RABBITMQ_QUEUE_DELAY_AUTO_DELETE', false),
                'exchange' => env('RABBITMQ_QUEUE_DELAY_EXCHANGE'),
                'queue_arguments' => [],
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Job Batching
    |--------------------------------------------------------------------------
    |
    | The following options configure the database and table that store job
    | batching information. These options can be updated to any database
    | connection and table which has been defined by your application.
    |
    */

    'batching' => [
        'database' => env('DB_CONNECTION', 'sqlite'),
        'table' => 'job_batches',
    ],

    /*
    |--------------------------------------------------------------------------
    | Failed Queue Jobs
    |--------------------------------------------------------------------------
    |
    | These options configure the behavior of failed queue job logging so you
    | can control how and where failed jobs are stored. Laravel ships with
    | support for storing failed jobs in a simple file or in a database.
    |
    | Supported drivers: "database-uuids", "dynamodb", "file", "null"
    |
    */

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
        'database' => env('DB_CONNECTION', 'sqlite'),
        'table' => 'failed_jobs',
    ],

];

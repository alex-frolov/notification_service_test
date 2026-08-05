<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;

class SetupRabbitMQQueue extends Command
{
    protected $signature = 'rabbitmq:setup-queue';

    protected $description = 'Setup RabbitMQ queue with priority support';

    public function handle(): void
    {
        $connection = new AMQPStreamConnection(
            config('rabbitmq.connections.default.host', 'rabbitmq'),
            (int) config('rabbitmq.connections.default.port', 5672),
            config('rabbitmq.connections.default.user', 'notification'),
            config('rabbitmq.connections.default.password', 'notification'),
            config('rabbitmq.connections.default.vhost', '/')
        );

        $channel = $connection->channel();

        // Main exchange
        $channel->exchange_declare('notification_exchange', 'direct', false, true, false);

        // Dead letter exchange
        $channel->exchange_declare('notifications.dlx', 'direct', false, true, false);

        // Failed notifications queue (bound to DLX)
        $channel->queue_declare(
            'notifications.failed',
            false,
            true,
            false,
            false,
            false
        );

        $channel->queue_bind('notifications.failed', 'notifications.dlx', 'notifications.failed');

        // Main notifications queue with priority and DLX support
        $channel->queue_declare(
            'notifications',
            false,
            true,
            false,
            false,
            false,
            [
                'x-max-priority' => ['I', 10],
                'x-dead-letter-exchange' => ['S', 'notifications.dlx'],
                'x-dead-letter-routing-key' => ['S', 'notifications.failed'],
            ]
        );

        $channel->queue_bind('notifications', 'notification_exchange', 'notifications');

        $channel->close();
        $connection->close();

        $this->info('RabbitMQ topology set up: exchange=notification_exchange, queue=notifications (with DLX)');
    }
}

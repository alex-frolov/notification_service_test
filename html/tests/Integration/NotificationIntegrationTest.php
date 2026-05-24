<?php

namespace Tests\Integration;

use App\Enums\Channel;
use App\Enums\Status;
use App\Jobs\NotificationJob;
use App\Models\Notification;
use App\Models\Recipient;
use Illuminate\Support\Facades\Redis;

class NotificationIntegrationTest extends IntegrationTestCase
{
    public function test_full_chain_sms_delivery(): void
    {
        $recipient = Recipient::factory()->create(['phone' => '+79001234567']);

        $notification = Notification::create([
            'channel' => Channel::SMS,
            'message' => 'Integration test SMS',
            'recipient_id' => $recipient->id,
            'status' => Status::IN_QUEUE,
            'priority' => 5,
        ]);

        $job = new NotificationJob($notification->id, 5);
        $job->handle();

        $notification->refresh();
        $this->assertSame(Status::DELIVERED, $notification->status);

        $this->assertDatabaseHas('notification_status_logs', [
            'notification_id' => $notification->id,
            'status' => Status::DELIVERED->value,
        ]);
    }

    public function test_full_chain_email_delivery(): void
    {
        $recipient = Recipient::factory()->create(['email' => 'test@example.com']);

        $notification = Notification::create([
            'channel' => Channel::EMAIL,
            'message' => 'Integration test email',
            'recipient_id' => $recipient->id,
            'status' => Status::IN_QUEUE,
            'priority' => 8,
        ]);

        $job = new NotificationJob($notification->id, 8);
        $job->handle();

        $notification->refresh();
        $this->assertSame(Status::DELIVERED, $notification->status);

        $this->assertDatabaseHas('notification_status_logs', [
            'notification_id' => $notification->id,
            'status' => Status::DELIVERED->value,
        ]);
    }

    public function test_deduplication_via_redis(): void
    {
        $recipient = Recipient::factory()->create();

        $firstNotification = Notification::create([
            'channel' => Channel::EMAIL,
            'message' => 'Dedup test message',
            'recipient_id' => $recipient->id,
            'status' => Status::IN_QUEUE,
            'priority' => 2,
        ]);

        $firstJob = new NotificationJob($firstNotification->id, 2);
        $firstJob->handle();
        $firstNotification->refresh();
        $this->assertSame(Status::DELIVERED, $firstNotification->status);

        $secondNotification = Notification::create([
            'channel' => Channel::EMAIL,
            'message' => 'Dedup test message',
            'recipient_id' => $recipient->id,
            'status' => Status::IN_QUEUE,
            'priority' => 2,
        ]);

        $secondJob = new NotificationJob($secondNotification->id, 2);

        $hash = hash('sha256', implode(':', [
            $secondNotification->channel->value,
            $secondNotification->recipient_id,
            $secondNotification->message,
        ]));

        if (Redis::exists("dedup:{$hash}")) {
            $secondJob->delete();
        } else {
            $secondJob->handle();
        }

        $secondNotification->refresh();
        $this->assertSame(Status::IN_QUEUE, $secondNotification->status);
    }

    public function test_priority_processing(): void
    {
        $recipient = Recipient::factory()->create();

        $lowPriorityNotification = Notification::create([
            'channel' => Channel::EMAIL,
            'message' => 'Low priority',
            'recipient_id' => $recipient->id,
            'status' => Status::IN_QUEUE,
            'priority' => 1,
        ]);

        $highPriorityNotification = Notification::create([
            'channel' => Channel::EMAIL,
            'message' => 'High priority',
            'recipient_id' => $recipient->id,
            'status' => Status::IN_QUEUE,
            'priority' => 10,
        ]);

        $lowJob = new NotificationJob($lowPriorityNotification->id, 1);
        $highJob = new NotificationJob($highPriorityNotification->id, 10);

        $this->assertLessThan($highJob->priority, $lowJob->priority);
        $this->assertSame(10, $highJob->priority);
        $this->assertSame(1, $lowJob->priority);
    }
}

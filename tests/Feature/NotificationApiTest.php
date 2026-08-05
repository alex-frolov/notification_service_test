<?php

namespace Tests\Feature;

use App\Contracts\MessageProviderInterface;
use App\Contracts\NoticeMessageInterface;
use App\Contracts\RandomOutcomeGenerator;
use App\Enums\Status;
use App\Jobs\NotificationJob;
use App\Models\Notification;
use App\Models\Recipient;
use App\Services\MessageProviderFactory;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->make(RandomOutcomeGenerator::class)->forceOutcome(true);
    }

    public function test_batch_send_returns_accepted(): void
    {
        Redis::shouldReceive('exists')
            ->andReturn(false);
        Redis::shouldReceive('setex')
            ->andReturn(true);

        $recipient = Recipient::factory()->create();

        $response = $this->postJson('/api/v1/notifications/batch', [
            'recipients' => [$recipient->id],
            'channel' => 'EMAIL',
            'message' => 'Test message',
        ]);

        $response->assertStatus(202);
        $response->assertJson([
            'enqueued' => 1,
        ]);
        $response->assertJsonStructure(['jobId', 'enqueued']);
    }

    public function test_batch_send_with_multiple_recipients(): void
    {
        Redis::shouldReceive('exists')
            ->andReturn(false);
        Redis::shouldReceive('setex')
            ->andReturn(true);

        $recipients = Recipient::factory()->count(3)->create();

        $response = $this->postJson('/api/v1/notifications/batch', [
            'recipients' => $recipients->pluck('id')->toArray(),
            'channel' => 'SMS',
            'message' => 'Broadcast message',
        ]);

        $response->assertStatus(202);
        $response->assertJson(['enqueued' => 3]);
    }

    public function test_batch_send_validates_required_fields(): void
    {
        $response = $this->postJson('/api/v1/notifications/batch', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['recipients', 'channel', 'message']);
    }

    public function test_batch_send_validates_recipients_exist(): void
    {
        $response = $this->postJson('/api/v1/notifications/batch', [
            'recipients' => [99999],
            'channel' => 'EMAIL',
            'message' => 'Test',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['recipients.0']);
    }

    public function test_batch_send_validates_channel(): void
    {
        $recipient = Recipient::factory()->create();

        $response = $this->postJson('/api/v1/notifications/batch', [
            'recipients' => [$recipient->id],
            'channel' => 'FAX',
            'message' => 'Test',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['channel']);
    }

    public function test_batch_send_transactional_sets_high_priority(): void
    {
        Redis::shouldReceive('exists')
            ->andReturn(false);
        Redis::shouldReceive('setex')
            ->andReturn(true);

        $recipient = Recipient::factory()->create();

        $response = $this->postJson('/api/v1/notifications/batch', [
            'recipients' => [$recipient->id],
            'channel' => 'EMAIL',
            'message' => 'Urgent notification',
            'transactional' => true,
        ]);

        $response->assertStatus(202);
        $this->assertDatabaseHas('notifications', [
            'recipient_id' => $recipient->id,
            'priority' => 10,
        ]);
    }

    public function test_batch_send_custom_priority(): void
    {
        Redis::shouldReceive('exists')
            ->andReturn(false);
        Redis::shouldReceive('setex')
            ->andReturn(true);

        $recipient = Recipient::factory()->create();

        $response = $this->postJson('/api/v1/notifications/batch', [
            'recipients' => [$recipient->id],
            'channel' => 'SMS',
            'message' => 'Priority message',
            'priority' => 7,
        ]);

        $response->assertStatus(202);
        $this->assertDatabaseHas('notifications', [
            'recipient_id' => $recipient->id,
            'priority' => 7,
        ]);
    }

    public function test_subscriber_notifications_returns_paginated_results(): void
    {
        $recipient = Recipient::factory()->create();
        Notification::factory()->count(5)->create([
            'recipient_id' => $recipient->id,
        ]);

        $response = $this->getJson("/api/v1/notifications/{$recipient->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'subscriberId',
            'notifications',
            'current_page',
            'per_page',
            'total',
        ]);
        $this->assertCount(5, $response->json('notifications'));
    }

    public function test_subscriber_notifications_empty(): void
    {
        $recipient = Recipient::factory()->create();

        $response = $this->getJson("/api/v1/notifications/{$recipient->id}");

        $response->assertStatus(200);
        $this->assertEmpty($response->json('notifications'));
        $this->assertSame(0, $response->json('total'));
    }

    public function test_subscriber_notifications_returns_404_for_nonexistent(): void
    {
        $response = $this->getJson('/api/v1/notifications/99999');

        $response->assertStatus(404);
    }

    public function test_job_status_returns_404_for_nonexistent(): void
    {
        $response = $this->getJson('/api/v1/jobs/99999');

        $response->assertStatus(404);
    }

    public function test_job_execution_updates_status_to_delivered(): void
    {
        $recipient = Recipient::factory()->create();
        $notification = Notification::factory()->create([
            'recipient_id' => $recipient->id,
            'status' => Status::IN_QUEUE,
        ]);

        $job = new NotificationJob($notification->id, 2);
        $job->handle();

        $notification->refresh();
        $this->assertSame(Status::DELIVERED, $notification->status);
        $this->assertDatabaseHas('notification_status_logs', [
            'notification_id' => $notification->id,
            'status' => Status::DELIVERED->value,
        ]);
    }

    public function test_job_handles_missing_notification_gracefully(): void
    {
        $job = new NotificationJob(99999, 2);

        $job->handle();

        $this->expectNotToPerformAssertions();
    }

    public function test_job_sets_send_status_before_provider_call(): void
    {
        $recipient = Recipient::factory()->create();
        $notification = Notification::factory()->create([
            'recipient_id' => $recipient->id,
            'status' => Status::IN_QUEUE,
        ]);

        $statusDuringProviderCall = null;

        $checkingProvider = new class($notification->id) implements MessageProviderInterface
        {
            public ?string $capturedStatus = null;

            public int $notificationId;

            public function __construct(int $notificationId)
            {
                $this->notificationId = $notificationId;
            }

            public function send(NoticeMessageInterface $notice): bool
            {
                $n = Notification::find($this->notificationId);
                $this->capturedStatus = $n->status->value;

                return true;
            }
        };

        $this->app->instance(MessageProviderFactory::class, new MessageProviderFactory([
            'sms' => $checkingProvider,
            'email' => $checkingProvider,
        ]));

        $job = new NotificationJob($notification->id, 2);
        $job->handle();

        // SEND was persisted to DB before the provider was called.
        // If the process crashes here, the notification stays SEND
        // without DELIVERED or FAIL.
        $this->assertSame(Status::SEND->value, $checkingProvider->capturedStatus);

        $notification->refresh();
        $this->assertSame(Status::DELIVERED, $notification->status);
    }

    public function test_job_failure_logs_error_status(): void
    {
        $recipient = Recipient::factory()->create();
        $notification = Notification::factory()->create([
            'recipient_id' => $recipient->id,
            'status' => Status::IN_QUEUE,
            'channel' => 'EMAIL',
        ]);

        $failingProvider = new class implements MessageProviderInterface
        {
            public function send(NoticeMessageInterface $notice): bool
            {
                return false;
            }
        };

        $this->app->instance(MessageProviderFactory::class, new MessageProviderFactory([
            'sms' => $failingProvider,
            'email' => $failingProvider,
        ]));

        $job = new NotificationJob($notification->id, 2);

        try {
            $job->handle();
            $this->fail('Expected exception was not thrown');
        } catch (\Exception $e) {
            $this->assertSame('Provider failed to send notification', $e->getMessage());
        }

        $this->assertDatabaseHas('notification_status_logs', [
            'notification_id' => $notification->id,
            'status' => Status::FAIL->value,
        ]);
    }
}

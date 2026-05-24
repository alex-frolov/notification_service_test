<?php

namespace Tests\Feature\UseCases;

use App\Enums\Status;
use App\Models\Notification;
use App\Models\Recipient;
use App\UseCases\Notification\GetJobStatusUseCase;
use Tests\TestCase;

class GetJobStatusUseCaseTest extends TestCase
{
    public function test_execute_returns_status_for_existing_notification(): void
    {
        $recipient = Recipient::factory()->create();
        $notification = Notification::factory()->create([
            'recipient_id' => $recipient->id,
            'status' => Status::IN_QUEUE,
        ]);

        $useCase = new GetJobStatusUseCase;
        $result = $useCase->execute($notification->id);

        $this->assertNotNull($result);
        $this->assertSame($notification->id, $result['jobId']);
        $this->assertSame(Status::IN_QUEUE->value, $result['status']);
    }

    public function test_execute_returns_delivered_status(): void
    {
        $recipient = Recipient::factory()->create();
        $notification = Notification::factory()->create([
            'recipient_id' => $recipient->id,
            'status' => Status::DELIVERED,
        ]);

        $useCase = new GetJobStatusUseCase;
        $result = $useCase->execute($notification->id);

        $this->assertSame(Status::DELIVERED->value, $result['status']);
    }

    public function test_execute_returns_fail_status(): void
    {
        $recipient = Recipient::factory()->create();
        $notification = Notification::factory()->create([
            'recipient_id' => $recipient->id,
            'status' => Status::FAIL,
        ]);

        $useCase = new GetJobStatusUseCase;
        $result = $useCase->execute($notification->id);

        $this->assertSame(Status::FAIL->value, $result['status']);
    }

    public function test_execute_returns_null_for_non_existent_notification(): void
    {
        $useCase = new GetJobStatusUseCase;
        $result = $useCase->execute(9999);

        $this->assertNull($result);
    }
}

<?php

namespace Tests\Unit\UseCases;

use App\UseCases\Notification\SendBatchNotificationUseCase;
use Tests\TestCase;

class SendBatchNotificationUseCaseTest extends TestCase
{
    public function test_execute_with_no_recipients(): void
    {
        $useCase = new SendBatchNotificationUseCase;

        $result = $useCase->execute([
            'recipients' => [],
            'channel' => 'EMAIL',
            'message' => 'Empty batch',
        ]);

        $this->assertSame(0, $result['enqueued']);
        $this->assertEmpty($result['jobIds']);
    }
}

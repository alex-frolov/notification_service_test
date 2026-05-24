<?php

namespace Tests\Feature\UseCases;

use App\Models\Recipient;
use App\UseCases\Notification\GetSubscriberNotificationsUseCase;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\TestCase;

class GetSubscriberNotificationsUseCaseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_execute_throws_for_nonexistent_subscriber(): void
    {
        $useCase = new GetSubscriberNotificationsUseCase;

        $this->expectException(ModelNotFoundException::class);

        $useCase->execute(99999);
    }

    public function test_execute_returns_notifications(): void
    {
        $recipient = Recipient::factory()->create();

        $useCase = new GetSubscriberNotificationsUseCase;
        $result = $useCase->execute($recipient->id);

        $this->assertSame($recipient->id, $result['subscriberId']);
        $this->assertArrayHasKey('current_page', $result);
        $this->assertArrayHasKey('per_page', $result);
        $this->assertArrayHasKey('total', $result);
    }
}

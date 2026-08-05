<?php

namespace Tests\Unit\Middleware;

use App\Enums\Channel;
use App\Middleware\DeduplicationMiddleware;
use App\Models\Notification;
use App\Models\Recipient;
use PHPUnit\Framework\TestCase;

class DeduplicationMiddlewareTest extends TestCase
{
    private function callGenerateHash(Notification $notification): string
    {
        $reflection = new \ReflectionMethod(DeduplicationMiddleware::class, 'generateHash');
        $middleware = new DeduplicationMiddleware;

        return $reflection->invoke($middleware, $notification);
    }

    public function test_generate_hash_is_sha256(): void
    {
        $recipient = new Recipient;
        $recipient->id = 5;

        $notification = new Notification;
        $notification->channel = Channel::EMAIL;
        $notification->recipient_id = 5;
        $notification->message = 'Hello World';

        $hash = $this->callGenerateHash($notification);

        $this->assertSame(64, strlen($hash));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $hash);
    }

    public function test_generate_hash_is_deterministic(): void
    {
        $recipient = new Recipient;
        $recipient->id = 5;

        $notification = new Notification;
        $notification->channel = Channel::EMAIL;
        $notification->recipient_id = 5;
        $notification->message = 'Hello World';

        $hash1 = $this->callGenerateHash($notification);
        $hash2 = $this->callGenerateHash($notification);

        $this->assertSame($hash1, $hash2);
    }

    public function test_generate_hash_differs_for_different_channels(): void
    {
        $recipient = new Recipient;
        $recipient->id = 5;

        $notification1 = new Notification;
        $notification1->channel = Channel::EMAIL;
        $notification1->recipient_id = 5;
        $notification1->message = 'Hello';

        $notification2 = new Notification;
        $notification2->channel = Channel::SMS;
        $notification2->recipient_id = 5;
        $notification2->message = 'Hello';

        $hash1 = $this->callGenerateHash($notification1);
        $hash2 = $this->callGenerateHash($notification2);

        $this->assertNotSame($hash1, $hash2);
    }

    public function test_generate_hash_differs_for_different_recipients(): void
    {
        $notification1 = new Notification;
        $notification1->channel = Channel::EMAIL;
        $notification1->recipient_id = 1;
        $notification1->message = 'Hello';

        $notification2 = new Notification;
        $notification2->channel = Channel::EMAIL;
        $notification2->recipient_id = 2;
        $notification2->message = 'Hello';

        $hash1 = $this->callGenerateHash($notification1);
        $hash2 = $this->callGenerateHash($notification2);

        $this->assertNotSame($hash1, $hash2);
    }

    public function test_generate_hash_differs_for_different_messages(): void
    {
        $recipient = new Recipient;
        $recipient->id = 5;

        $notification1 = new Notification;
        $notification1->channel = Channel::EMAIL;
        $notification1->recipient_id = 5;
        $notification1->message = 'Hello';

        $notification2 = new Notification;
        $notification2->channel = Channel::EMAIL;
        $notification2->recipient_id = 5;
        $notification2->message = 'World';

        $hash1 = $this->callGenerateHash($notification1);
        $hash2 = $this->callGenerateHash($notification2);

        $this->assertNotSame($hash1, $hash2);
    }
}

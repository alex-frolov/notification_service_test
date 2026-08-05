<?php

namespace Tests\Unit;

use App\Models\Recipient;
use App\Services\NoticeMessage;
use PHPUnit\Framework\TestCase;

class NoticeMessageTest extends TestCase
{
    public function test_get_to_returns_recipient(): void
    {
        $recipient = new Recipient;
        $recipient->id = 1;

        $message = new NoticeMessage($recipient, 'Hello');

        $this->assertSame($recipient, $message->getTo());
    }

    public function test_get_message_returns_message(): void
    {
        $recipient = new Recipient;
        $recipient->id = 1;

        $message = new NoticeMessage($recipient, 'Test message');

        $this->assertSame('Test message', $message->getMessage());
    }
}

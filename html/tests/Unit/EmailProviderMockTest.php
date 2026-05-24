<?php

namespace Tests\Unit;

use App\Contracts\NoticeMessageInterface;
use App\Contracts\RandomOutcomeGenerator;
use App\Services\EmailProviderMock;
use PHPUnit\Framework\TestCase;

class EmailProviderMockTest extends TestCase
{
    public function test_send_returns_true_when_outcome_succeeds(): void
    {
        $outcome = $this->createMock(RandomOutcomeGenerator::class);
        $outcome->method('shouldSucceed')->willReturn(true);

        $provider = new EmailProviderMock($outcome);
        $notice = $this->createMock(NoticeMessageInterface::class);

        $this->assertTrue($provider->send($notice));
    }

    public function test_send_returns_false_when_outcome_fails(): void
    {
        $outcome = $this->createMock(RandomOutcomeGenerator::class);
        $outcome->method('shouldSucceed')->willReturn(false);

        $provider = new EmailProviderMock($outcome);
        $notice = $this->createMock(NoticeMessageInterface::class);

        $this->assertFalse($provider->send($notice));
    }
}

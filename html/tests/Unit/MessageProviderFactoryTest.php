<?php

namespace Tests\Unit;

use App\Contracts\MessageProviderInterface;
use App\Enums\Channel;
use App\Services\MessageProviderFactory;
use PHPUnit\Framework\TestCase;

class MessageProviderFactoryTest extends TestCase
{
    public function test_get_provider_returns_sms_provider(): void
    {
        $smsProvider = $this->createMock(MessageProviderInterface::class);
        $emailProvider = $this->createMock(MessageProviderInterface::class);

        $factory = new MessageProviderFactory([
            'sms' => $smsProvider,
            'email' => $emailProvider,
        ]);

        $this->assertSame($smsProvider, $factory->getProvider(Channel::SMS));
    }

    public function test_get_provider_returns_email_provider(): void
    {
        $smsProvider = $this->createMock(MessageProviderInterface::class);
        $emailProvider = $this->createMock(MessageProviderInterface::class);

        $factory = new MessageProviderFactory([
            'sms' => $smsProvider,
            'email' => $emailProvider,
        ]);

        $this->assertSame($emailProvider, $factory->getProvider(Channel::EMAIL));
    }

    public function test_get_provider_handles_both_channels(): void
    {
        $smsProvider = $this->createMock(MessageProviderInterface::class);
        $emailProvider = $this->createMock(MessageProviderInterface::class);

        $factory = new MessageProviderFactory([
            'sms' => $smsProvider,
            'email' => $emailProvider,
        ]);

        $channels = [Channel::SMS, Channel::EMAIL];
        foreach ($channels as $channel) {
            $provider = $factory->getProvider($channel);
            $this->assertInstanceOf(MessageProviderInterface::class, $provider);
        }
    }
}

<?php

namespace App\Services;

use App\Contracts\MessageProviderInterface;
use App\Enums\Channel;

class MessageProviderFactory
{
    /**
     * @param  array<string, MessageProviderInterface>  $providers
     */
    public function __construct(
        private readonly array $providers,
    ) {}

    public function getProvider(Channel $channel): MessageProviderInterface
    {
        return match ($channel) {
            Channel::SMS => $this->providers['sms'],
            Channel::EMAIL => $this->providers['email'],
        };
    }
}

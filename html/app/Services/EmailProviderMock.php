<?php

namespace App\Services;

use App\Contracts\MessageProviderInterface;
use App\Contracts\NoticeMessageInterface;
use App\Contracts\RandomOutcomeGenerator;

class EmailProviderMock implements MessageProviderInterface
{
    public function __construct(
        private readonly RandomOutcomeGenerator $outcomeGenerator,
    ) {}

    public function send(NoticeMessageInterface $notice): bool
    {
        usleep(mt_rand(100000, 500000));

        return $this->outcomeGenerator->shouldSucceed();
    }
}

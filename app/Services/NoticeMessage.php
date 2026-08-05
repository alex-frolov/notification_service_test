<?php

namespace App\Services;

use App\Contracts\NoticeMessageInterface;
use App\Models\Recipient;

class NoticeMessage implements NoticeMessageInterface
{
    public function __construct(
        private readonly Recipient $to,
        private readonly string $message,
    ) {}

    public function getTo(): Recipient
    {
        return $this->to;
    }

    public function getMessage(): string
    {
        return $this->message;
    }
}

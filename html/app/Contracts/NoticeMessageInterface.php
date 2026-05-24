<?php

namespace App\Contracts;

use App\Models\Recipient;

interface NoticeMessageInterface
{
    public function getTo(): Recipient;

    public function getMessage(): string;
}

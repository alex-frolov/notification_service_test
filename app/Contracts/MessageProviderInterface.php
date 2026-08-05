<?php

namespace App\Contracts;

interface MessageProviderInterface
{
    public function send(NoticeMessageInterface $notice): bool;
}

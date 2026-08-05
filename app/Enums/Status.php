<?php

namespace App\Enums;

enum Status: string
{
    case IN_QUEUE = 'IN_QUEUE';
    case SEND = 'SEND';
    case DELIVERED = 'DELIVERED';
    case FAIL = 'FAIL';
}

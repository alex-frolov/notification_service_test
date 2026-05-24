<?php

namespace Tests\Unit\Models;

use App\Enums\Channel;
use App\Enums\Status;
use App\Models\Notification;
use App\Models\NotificationStatusLog;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    public function test_fillable_attributes(): void
    {
        $notification = new Notification;

        $this->assertSame([
            'channel',
            'message',
            'recipient_id',
            'status',
            'priority',
        ], $notification->getFillable());
    }

    public function test_casts(): void
    {
        $notification = new Notification;

        $casts = $notification->getCasts();

        $this->assertSame(Channel::class, $casts['channel']);
        $this->assertSame(Status::class, $casts['status']);
        $this->assertSame('integer', $casts['priority']);
    }

    public function test_recipient_relation(): void
    {
        $notification = new Notification;

        $relation = $notification->recipient();

        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertSame('recipient_id', $relation->getForeignKeyName());
    }

    public function test_status_logs_relation(): void
    {
        $notification = new Notification;

        $relation = $notification->statusLogs();

        $this->assertInstanceOf(HasMany::class, $relation);
        $this->assertInstanceOf(NotificationStatusLog::class, $relation->getRelated());
    }
}

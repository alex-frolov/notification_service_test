<?php

namespace Tests\Unit\Models;

use App\Enums\Status;
use App\Models\Notification;
use App\Models\NotificationStatusLog;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tests\TestCase;

class NotificationStatusLogTest extends TestCase
{
    public function test_fillable_attributes(): void
    {
        $log = new NotificationStatusLog;

        $this->assertSame([
            'notification_id',
            'status',
            'changed_at',
            'error_message',
        ], $log->getFillable());
    }

    public function test_timestamps_are_disabled(): void
    {
        $log = new NotificationStatusLog;

        $this->assertFalse($log->timestamps);
    }

    public function test_casts(): void
    {
        $log = new NotificationStatusLog;

        $casts = $log->getCasts();

        $this->assertSame(Status::class, $casts['status']);
        $this->assertSame('datetime', $casts['changed_at']);
    }

    public function test_notification_relation(): void
    {
        $log = new NotificationStatusLog;

        $relation = $log->notification();

        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertInstanceOf(Notification::class, $relation->getRelated());
    }
}

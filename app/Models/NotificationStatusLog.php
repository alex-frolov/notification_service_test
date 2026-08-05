<?php

namespace App\Models;

use App\Enums\Status;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['notification_id', 'status', 'changed_at', 'error_message'])]
class NotificationStatusLog extends Model
{
    public $timestamps = false;

    /**
     * Cast attributes.
     */
    protected $casts = [
        'status' => Status::class,
        'changed_at' => 'datetime',
    ];

    /**
     * Get the notification that owns this status log.
     *
     * @return BelongsTo<Notification, $this>
     */
    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class);
    }
}

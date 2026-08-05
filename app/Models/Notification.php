<?php

namespace App\Models;

use App\Enums\Channel;
use App\Enums\Status;
use Database\Factories\NotificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['channel', 'message', 'recipient_id', 'status', 'priority'])]
class Notification extends Model
{
    /** @use HasFactory<NotificationFactory> */
    use HasFactory;

    /**
     * Cast attributes to native types / enum objects.
     */
    protected $casts = [
        'channel' => Channel::class,
        'status' => Status::class,
        'priority' => 'integer',
    ];

    /**
     * Get the recipient that owns the notification.
     *
     * @return BelongsTo<Recipient, $this>
     */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(Recipient::class);
    }

    /**
     * Get the status logs for the notification.
     *
     * @return HasMany<NotificationStatusLog, $this>
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(NotificationStatusLog::class);
    }
}

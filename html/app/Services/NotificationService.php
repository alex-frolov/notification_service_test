<?php

namespace App\Services;

use App\Enums\Status;
use App\Models\Notification;
use App\Models\NotificationStatusLog;

class NotificationService
{
    public function updateStatus(Notification $notification, Status $status, ?string $errorMessage = null): void
    {
        $notification->status = $status;
        $notification->save();

        $logData = [
            'notification_id' => $notification->id,
            'status' => $status,
            'changed_at' => now(),
        ];

        if ($errorMessage !== null) {
            $logData['error_message'] = $errorMessage;
        }

        NotificationStatusLog::create($logData);
    }
}

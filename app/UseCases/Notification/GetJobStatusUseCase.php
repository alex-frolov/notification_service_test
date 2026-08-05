<?php

namespace App\UseCases\Notification;

use App\Models\Notification;

class GetJobStatusUseCase
{
    /**
     * @return array{jobId: int, status: string}|null
     */
    public function execute(int $notificationId): ?array
    {
        $notification = Notification::find($notificationId);

        if (! $notification) {
            return null;
        }

        return [
            'jobId' => $notification->id,
            'status' => $notification->status->value,
        ];
    }
}

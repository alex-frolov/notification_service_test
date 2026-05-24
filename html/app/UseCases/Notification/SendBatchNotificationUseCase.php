<?php

namespace App\UseCases\Notification;

use App\Enums\Status;
use App\Jobs\NotificationJob;
use App\Models\Notification;

class SendBatchNotificationUseCase
{
    /**
     * @param  array{recipients: int[], channel: string, message: string, priority?: int, transactional?: bool}  $data
     * @return array{jobIds: list<mixed>, enqueued: int}
     */
    public function execute(array $data): array
    {
        $priority = $data['priority'] ?? 2;
        if (! empty($data['transactional'])) {
            $priority = 10;
        }

        $enqueued = 0;
        $jobIds = [];

        foreach ($data['recipients'] as $recipientId) {
            $notification = Notification::create([
                'channel' => $data['channel'],
                'message' => $data['message'],
                'recipient_id' => $recipientId,
                'status' => Status::IN_QUEUE,
                'priority' => $priority,
            ]);

            $job = new NotificationJob($notification->id, $priority);
            dispatch($job);
            $jobIds[] = $notification->id;
            $enqueued++;
        }

        return [
            'jobIds' => $jobIds,
            'enqueued' => $enqueued,
        ];
    }
}

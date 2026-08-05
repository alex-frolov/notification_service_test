<?php

namespace App\Middleware;

use App\Enums\Status;
use App\Jobs\NotificationJob;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Redis;

class DeduplicationMiddleware
{
    public function handle(NotificationJob $job, callable $next): mixed
    {
        $notification = Notification::find($job->notificationId);
        if (! $notification) {
            $job->delete();

            return null;
        }

        $hash = $this->generateHash($notification);

        if (Redis::exists("dedup:{$hash}")) {
            /** @var NotificationService $notificationService */
            $notificationService = app(NotificationService::class);
            $notificationService->updateStatus(
                $notification,
                Status::DELIVERED,
                'Duplicate — skipped, original already delivered',
            );

            $job->delete();

            return null;
        }

        Redis::setex(
            "dedup:{$hash}",
            config('notification.deduplication_ttl'),
            1,
        );

        return $next($job);
    }

    private function generateHash(Notification $notification): string
    {
        $data = implode(':', [
            $notification->channel->value,
            $notification->recipient_id,
            $notification->message,
        ]);

        return hash('sha256', $data);
    }
}

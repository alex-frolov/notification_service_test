<?php

namespace App\Jobs;

use App\Enums\Status;
use App\Middleware\DeduplicationMiddleware;
use App\Models\Notification;
use App\Services\MessageProviderFactory;
use App\Services\NoticeMessage;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class NotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Maximum number of retry attempts.
     */
    public int $tries = 5;

    /**
     * The notification ID.
     */
    public int $notificationId;

    /**
     * Priority of the job (0‑10).
     */
    public int $priority;

    /**
     * Create a new job instance.
     */
    public function __construct(int $notificationId, int $priority = 2)
    {
        $this->notificationId = $notificationId;
        $this->priority = $priority;
        // Assign to the notifications queue.
        $this->onQueue('notifications');
    }

    /**
     * Get the middleware the job should pass through.
     *
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            new DeduplicationMiddleware,
            (new WithoutOverlapping((string) $this->notificationId))->releaseAfter(60),
            new RateLimited('notifications'),
        ];
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $notification = Notification::find($this->notificationId);
        if (! $notification) {
            return;
        }

        /** @var NotificationService $notificationService */
        $notificationService = app(NotificationService::class);

        $notificationService->updateStatus($notification, Status::SEND);

        try {
            $this->sendNotification($notification);

            $notificationService->updateStatus($notification, Status::DELIVERED);
        } catch (\Exception $exception) {
            Log::error('Notification failed', [
                'notification_id' => $notification->id,
                'error' => $exception->getMessage(),
            ]);

            $notificationService->updateStatus($notification, Status::FAIL, $exception->getMessage());

            throw $exception;
        }
    }

    /**
     * Send notification using provider from factory.
     */
    private function sendNotification(Notification $notification): void
    {
        /** @var MessageProviderFactory $factory */
        $factory = app(MessageProviderFactory::class);
        $provider = $factory->getProvider($notification->channel);

        $recipient = $notification->recipient;
        if (! $recipient) {
            throw new \Exception('Recipient not found for notification');
        }

        $message = new NoticeMessage($recipient, $notification->message);

        $success = $provider->send($message);

        if (! $success) {
            throw new \Exception('Provider failed to send notification');
        }
    }

    /**
     * Define backoff delays for retries.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [5, 10, 20];
    }
}

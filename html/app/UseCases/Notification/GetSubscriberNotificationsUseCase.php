<?php

namespace App\UseCases\Notification;

use App\Models\Notification;
use App\Models\Recipient;

class GetSubscriberNotificationsUseCase
{
    /**
     * @return array{subscriberId: int, notifications: array<int, Notification>, current_page: int, per_page: int, total: int}
     */
    public function execute(int $subscriberId, int $page = 1, int $perPage = 15): array
    {
        $recipient = Recipient::findOrFail($subscriberId);

        $paginator = $recipient->notifications()
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], 'page', $page);

        return [
            'subscriberId' => $recipient->id,
            'notifications' => $paginator->items(),
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }
}

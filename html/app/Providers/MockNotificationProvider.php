<?php

namespace App\Providers;

use App\Models\Notification;

class MockNotificationProvider
{
    /**
     * Send notification using mock provider.
     */
    public function send(Notification $notification): void
    {
        // Mock sending logic - simulate network delay
        usleep(mt_rand(100000, 500000)); // 0.1-0.5 seconds

        // Simulate occasional failures (10% chance)
        if (mt_rand(1, 100) <= 10) {
            throw new \Exception('Mock provider failed to send notification');
        }
    }
}

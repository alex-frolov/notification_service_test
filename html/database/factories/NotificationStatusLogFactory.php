<?php

namespace Database\Factories;

use App\Enums\Status;
use App\Models\Notification;
use App\Models\NotificationStatusLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationStatusLog>
 */
class NotificationStatusLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'notification_id' => Notification::factory(),
            'status' => $this->faker->randomElement(Status::cases()),
            // 'changed_at' => $this->faker->dateTimeNow(), // optional, defaults to CURRENT_TIMESTAMP
        ];
    }
}

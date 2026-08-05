<?php

namespace Database\Factories;

use App\Enums\Channel;
use App\Enums\Status;
use App\Models\Notification;
use App\Models\Recipient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'channel' => $this->faker->randomElement([Channel::SMS, Channel::EMAIL]),
            'message' => $this->faker->sentence(),
            // Create a recipient on the fly
            'recipient_id' => Recipient::factory(),
            'status' => $this->faker->randomElement(Status::cases()),
            'priority' => $this->faker->numberBetween(0, 100),
        ];
    }
}

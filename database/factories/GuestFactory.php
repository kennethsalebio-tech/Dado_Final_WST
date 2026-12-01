<?php

namespace Database\Factories;

use App\Enums\RsvpStatus;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Guest>
 */
class GuestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'rsvp_status' => fake()->randomElement(RsvpStatus::cases()),
            'party_size' => fake()->numberBetween(1, 4),
            'responded_at' => fake()->optional()->dateTimeBetween('-1 month', 'now'),
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'rsvp_status' => RsvpStatus::Accepted,
            'responded_at' => now(),
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Contribution>
 */
class ContributionFactory extends Factory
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
            'guest_id' => null,
            'contributor_name' => fake()->name(),
            'amount' => fake()->randomFloat(2, 100, 10000),
            'method' => fake()->randomElement(['cash', 'gcash', 'bank', 'other']),
            'received_on' => fake()->dateTimeBetween('-2 months', 'now'),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Expense>
 */
class ExpenseFactory extends Factory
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
            'user_id' => User::factory(),
            'category' => fake()->randomElement(['venue', 'catering', 'decoration', 'sound', 'supplies', 'other']),
            'description' => fake()->sentence(4),
            'amount' => fake()->randomFloat(2, 100, 15000),
            'incurred_on' => fake()->dateTimeBetween('-2 months', 'now'),
        ];
    }
}

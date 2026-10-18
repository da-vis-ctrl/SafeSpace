<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\MoodEntry>
 */
class MoodEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'mood' => fake()->numberBetween(1, 5),
            'note' => fake()->optional()->sentence(),
            'entry_date' => fake()->unique()->dateTimeBetween('-90 days', 'now')->format('Y-m-d'),
            'is_seed' => true,
        ];
    }
}
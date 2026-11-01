<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\MoodEntry>
 */
class MoodEntryFactory extends Factory
{
    /**
     * Each new test mood gets the next earlier day (today, yesterday, ...),
     * so two moods can never land on the same date. A random date sometimes
     * clashed with the one-mood-per-day rule and made tests fail at random.
     */
    private static int $daysAgo = 0;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'mood' => fake()->numberBetween(1, 5),
            'note' => fake()->optional()->sentence(),
            'entry_date' => now()->subDays(self::$daysAgo++)->toDateString(),
            'is_seed' => true,
        ];
    }
}
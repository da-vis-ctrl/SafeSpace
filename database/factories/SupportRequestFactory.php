<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\SupportRequest>
 */
class SupportRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'student_id' => User::factory(),
            'topic' => 'academic',
            'message' => fake()->paragraph(),
            'preferred_mode' => 'online',
            'is_seed' => true,
        ];
    }
}
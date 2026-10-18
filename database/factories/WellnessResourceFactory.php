<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\WellnessResource>
 */
class WellnessResourceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category' => 'self_help',
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'is_verified' => false,
            'show_in_crisis_panel' => false,
            'is_active' => true,
            'sort_order' => 0,
            'is_seed' => true,
        ];
    }
}
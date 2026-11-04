<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<\App\Models\Campus>
 */
class CampusFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->city() . ' campus';

        return [
            'slug' => Str::slug($name),
            'name' => $name,
            'is_active' => true,
            'sort_order' => 0,
            'is_seed' => true,
        ];
    }
}

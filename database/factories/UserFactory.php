<?php

namespace Database\Factories;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            // Temporary test alias; replaced by the friendly alias generator in Step 2.4.
            'alias' => app(\App\Services\AliasGenerator::class)->generate(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => Role::Student,
            'status' => 'active',
            'is_seed' => true,   // anything made by a factory is test data
            'remember_token' => Str::random(10),
        ];
    }

    public function role(Role $role): static
    {
        return $this->state(fn () => ['role' => $role]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => 'suspended']);
    }
}
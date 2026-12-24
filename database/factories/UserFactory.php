<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '017'.fake()->numerify('########'),
            'password' => static::$password ??= Hash::make('password'),
            // Strict mode needs every column that access checks read to be present.
            'remember_token' => null,
            'role' => null,
            'blocked_at' => null,
            'admin_notes' => null,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /** Staff with two-step login already set up. */
    public function staff(string $role = Role::OWNER): static
    {
        return $this->state(fn () => [
            'role' => $role,
            'two_factor_secret' => encrypt('TESTSECRETTESTSE'),
            'two_factor_recovery_codes' => encrypt('[]'),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}

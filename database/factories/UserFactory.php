<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'is_active' => true,
            // 2FA bắt buộc (ADR-002): user mẫu đã cài sẵn; withoutMfa() = chưa cài
            'app_authentication_secret' => 'JBSWY3DPEHPK3PXP',
        ];
    }

    public function withoutMfa(): static
    {
        return $this->state(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null]);
    }

    public function role(string $role): static
    {
        return $this->afterCreating(fn (User $u) => $u->assignRole($role));
    }
}

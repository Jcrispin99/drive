<?php

namespace Database\Factories;

use App\Models\User;
use App\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'plan' => Plan::Trial,
            'plan_ends_at' => now()->addDays(7),
        ];
    }

    /**
     * Indicate that the account is on the paid plan for the next month.
     */
    public function basic(): static
    {
        return $this->state(fn (array $attributes) => [
            'plan' => Plan::Basic,
            'plan_ends_at' => now()->addMonth(),
        ]);
    }

    /**
     * Indicate that the account's plan has run out.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'plan_ends_at' => now()->subMinute(),
        ]);
    }

    /**
     * Indicate that the account can record payments and suspend accounts.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_admin' => true,
        ]);
    }

    /**
     * Indicate that the account was never given a plan.
     */
    public function withoutPlan(): static
    {
        return $this->state(fn (array $attributes) => [
            'plan' => null,
            'plan_ends_at' => null,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}

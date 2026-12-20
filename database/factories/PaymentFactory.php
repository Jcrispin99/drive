<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\User;
use App\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'recorded_by' => User::factory()->admin(),
            'amount_cents' => 1000,
            'method' => fake()->randomElement(PaymentMethod::cases()),
            'reference' => null,
            'months' => 1,
            'plan_ends_at' => now()->addMonth(),
        ];
    }
}

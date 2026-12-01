<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transfer>
 */
class TransferFactory extends Factory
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
            'source_account_id' => fn (array $attributes): int => Account::factory()->create([
                'user_id' => $attributes['user_id'],
                'currency' => 'RON',
            ])->id,
            'destination_account_id' => fn (array $attributes): int => Account::factory()->create([
                'user_id' => $attributes['user_id'],
                'currency' => 'RON',
            ])->id,
            'source_amount' => '10.00',
            'destination_amount' => '10.0000',
            'exchange_rate' => '1.0000000000',
            'transfer_date' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'description' => fake()->sentence(4),
            'notes' => null,
        ];
    }
}

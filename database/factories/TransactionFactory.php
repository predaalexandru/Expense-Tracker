<?php

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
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
            'account_id' => function (array $attributes): int {
                return Account::factory()->create(['user_id' => $attributes['user_id']])->id;
            },
            'category_id' => null,
            'recurring_transaction_id' => null,
            'scheduled_for' => null,
            'transaction_type' => TransactionType::Expense,
            'amount' => '10.00',
            'transaction_date' => '2026-01-01',
            'description' => fake()->sentence(4),
            'notes' => null,
        ];
    }
}

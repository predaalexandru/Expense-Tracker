<?php

namespace Database\Factories;

use App\Enums\RecurrenceFrequency;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\RecurringTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecurringTransaction>
 */
class RecurringTransactionFactory extends Factory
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
            'transaction_type' => TransactionType::Expense,
            'amount' => '10.00',
            'frequency' => RecurrenceFrequency::Monthly,
            'interval' => 1,
            'start_date' => '2026-01-01',
            'end_date' => null,
            'next_execution_date' => '2026-01-01',
            'description' => fake()->sentence(4),
            'notes' => null,
            'is_active' => true,
        ];
    }
}

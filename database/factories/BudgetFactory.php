<?php

namespace Database\Factories;

use App\Enums\CategoryType;
use App\Models\Budget;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Budget>
 */
class BudgetFactory extends Factory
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
            'category_id' => function (array $attributes): int {
                return Category::factory()->create([
                    'user_id' => $attributes['user_id'],
                    'category_type' => CategoryType::Expense,
                ])->id;
            },
            'currency' => 'RON',
            'period_start' => '2026-01-01',
            'period_end' => '2026-01-31',
            'amount_limit' => '250.0000',
        ];
    }
}

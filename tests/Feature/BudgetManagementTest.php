<?php

namespace Tests\Feature;

use App\Enums\CategoryType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use App\Support\BudgetSpendingCalculator;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BudgetManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_user_can_create_a_budget_for_an_owned_expense_category_and_view_it(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);

        $this->actingAs($user)->post(route('budgets.store'), $this->validInput($category))->assertRedirect();

        $budget = $user->budgets()->firstOrFail();
        $this->assertSame('250.0000', $budget->amount_limit);
        $this->assertSame($user->id, $budget->user->id);
        $this->assertSame($category->id, $budget->category->id);
        $this->actingAs($user)->get(route('budgets.show', $budget))->assertOk()->assertSee('250.0000')->assertSee('În limite');
    }

    public function test_budget_rejects_unknown_currency_and_amount_precision_exceeding_currency_rules(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);

        foreach ([['XXX', '10.00'], ['RON', '10.001'], ['JPY', '10.1'], ['KWD', '10.1234'], ['EUR', '0.00'], ['USD', '-2.00']] as [$currency, $amount]) {
            $this->actingAs($user)->post(route('budgets.store'), $this->validInput($category, [
                'currency' => $currency,
                'amount_limit' => $amount,
            ]))->assertSessionHasErrors();
        }

        $this->assertDatabaseCount('budgets', 0);

        foreach ([['JPY', '10'], ['KWD', '10.123'], ['EUR', '10.99']] as [$currency, $amount]) {
            $this->post(route('budgets.store'), $this->validInput($category, [
                'currency' => $currency,
                'amount_limit' => $amount,
            ]))->assertRedirect();
        }

        $this->assertDatabaseCount('budgets', 3);
    }

    public function test_owner_can_edit_and_delete_a_budget_and_filter_by_month_and_category(): void
    {
        $user = User::factory()->create();
        $firstCategory = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense, 'name' => 'Casa']);
        $secondCategory = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense, 'name' => 'Transport']);
        $budget = $this->createBudget($user, $firstCategory);
        $otherBudget = $this->createBudget($user, $secondCategory);

        $this->actingAs($user)->get(route('budgets.index', ['period' => '2026-01', 'category_id' => $firstCategory->id]))
            ->assertOk()->assertSee('Casa')->assertDontSee(route('budgets.show', $otherBudget));
        $this->put(route('budgets.update', $budget), $this->validInput($firstCategory, ['amount_limit' => '300.00']))
            ->assertRedirect(route('budgets.show', $budget));
        $this->assertDatabaseHas('budgets', ['id' => $budget->id, 'category_id' => $firstCategory->id, 'amount_limit' => '300.0000']);
        $this->delete(route('budgets.destroy', $otherBudget))->assertRedirect(route('budgets.index'));
        $this->assertDatabaseMissing('budgets', ['id' => $otherBudget->id]);
    }

    public function test_budget_requires_an_owned_expense_category(): void
    {
        $user = User::factory()->create();
        $owner = User::factory()->create();
        $income = Category::factory()->for($user)->create(['category_type' => CategoryType::Income]);
        $foreignExpense = Category::factory()->for($owner)->create(['category_type' => CategoryType::Expense]);

        $this->actingAs($user)->post(route('budgets.store'), $this->validInput($income))->assertSessionHasErrors('category_id');
        $this->post(route('budgets.store'), $this->validInput($foreignExpense))->assertSessionHasErrors('category_id');
        $this->assertDatabaseCount('budgets', 0);
    }

    public function test_database_composite_foreign_key_prevents_budget_from_referencing_another_users_category(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $foreignCategory = Category::factory()->for($otherUser)->create(['category_type' => CategoryType::Expense]);

        $this->expectException(QueryException::class);
        Budget::query()->create([
            'user_id' => $user->id,
            'category_id' => $foreignCategory->id,
            'currency' => 'RON',
            'period_start' => '2026-01-01',
            'period_end' => '2026-01-31',
            'amount_limit' => '10.0000',
        ]);
    }

    public function test_budget_is_owner_scoped_for_listing_detail_edits_and_deletion(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $ownedBudget = $this->createBudget($user);
        $foreignBudget = $this->createBudget($otherUser);

        $this->actingAs($user)->get(route('budgets.index'))->assertOk()->assertSee($ownedBudget->category->name)->assertDontSee($foreignBudget->category->name);
        $this->get(route('budgets.show', $foreignBudget))->assertNotFound();
        $this->get(route('budgets.edit', $foreignBudget))->assertNotFound();
        $this->put(route('budgets.update', $foreignBudget), $this->validInput($ownedBudget->category))->assertNotFound();
        $this->delete(route('budgets.destroy', $foreignBudget))->assertNotFound();
        $this->assertModelExists($foreignBudget);
    }

    public function test_budget_rejects_duplicate_category_period_and_currency_and_database_unique_key_blocks_races(): void
    {
        $user = User::factory()->create();
        $budget = $this->createBudget($user);

        $this->actingAs($user)->post(route('budgets.store'), $this->validInput($budget->category))->assertSessionHasErrors('period_start');

        $this->expectException(QueryException::class);
        Budget::query()->create([
            'user_id' => $user->id,
            'category_id' => $budget->category_id,
            'currency' => $budget->currency,
            'period_start' => $budget->period_start->format('Y-m-d'),
            'period_end' => $budget->period_end->format('Y-m-d'),
            'amount_limit' => '500.0000',
        ]);
    }

    public function test_budget_requires_a_full_calendar_month_and_valid_date_range(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);

        foreach ([['2026-01-02', '2026-01-31'], ['2026-01-01', '2026-01-30'], ['2026-02-01', '2026-01-31']] as [$start, $end]) {
            $this->actingAs($user)->post(route('budgets.store'), $this->validInput($category, [
                'period_start' => $start,
                'period_end' => $end,
            ]))->assertSessionHasErrors();
        }

        $this->assertDatabaseCount('budgets', 0);
    }

    public function test_spending_is_exact_decimal_and_filters_by_owner_category_type_period_and_account_currency(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $childCategory = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense, 'parent_id' => $category->id]);
        $incomeCategory = Category::factory()->for($user)->create(['category_type' => CategoryType::Income]);
        $budget = $this->createBudget($user, $category, ['amount_limit' => '1.00']);

        $first = $this->createTransaction($user, $category, '0.10', '2026-01-01');
        $second = $this->createTransaction($user, $category, '0.20', '2026-01-31');
        $this->createTransaction($user, $category, '5.00', '2026-02-01');
        $this->createTransaction($user, $childCategory, '8.00', '2026-01-15');
        $this->createTransaction($user, $incomeCategory, '6.00', '2026-01-15', TransactionType::Income);
        $otherCurrencyAccount = Account::factory()->for($user)->create(['currency' => 'EUR']);
        Transaction::factory()->for($user)->create([
            'account_id' => $otherCurrencyAccount->id,
            'category_id' => $category->id,
            'transaction_type' => TransactionType::Expense,
            'amount' => '7.00',
            'transaction_date' => '2026-01-15',
        ]);
        $this->createTransaction($otherUser, Category::factory()->for($otherUser)->create(['category_type' => CategoryType::Expense]), '9.00', '2026-01-15');
        Transfer::factory()->for($user)->create(['transfer_date' => '2026-01-15']);

        $summary = app(BudgetSpendingCalculator::class)->summarize($budget);

        $this->assertSame('0.3000', $summary['spent']);
        $this->assertSame('0.7000', $summary['remaining']);
        $this->assertSame('30.0', $summary['percentage']);
        $this->assertFalse($summary['is_over_budget']);

        $first->update(['amount' => '0.75']);
        $second->delete();

        $summaryAfterTransactionChanges = app(BudgetSpendingCalculator::class)->summarize($budget->fresh());
        $this->assertSame('0.7500', $summaryAfterTransactionChanges['spent']);
        $this->assertSame('0.2500', $summaryAfterTransactionChanges['remaining']);
    }

    public function test_over_budget_state_and_percentage_are_calculated_without_float_arithmetic(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $budget = $this->createBudget($user, $category, ['amount_limit' => '100.00']);
        $this->createTransaction($user, $category, '125.00', '2026-01-15');

        $this->actingAs($user)->get(route('budgets.show', $budget))
            ->assertOk()
            ->assertSee('125.0000')
            ->assertSee('-25.0000')
            ->assertSee('125.0%')
            ->assertSee('Depășit');
    }

    public function test_budget_model_relations_and_category_delete_restriction_work(): void
    {
        $user = User::factory()->create();
        $budget = $this->createBudget($user);

        $this->assertTrue($budget->user->is($user));
        $this->assertTrue($budget->category->is($user->categories()->findOrFail($budget->category_id)));
        $this->assertTrue($user->budgets()->whereKey($budget->id)->exists());
        $this->assertTrue($budget->category->budgets()->whereKey($budget->id)->exists());

        $this->expectException(QueryException::class);
        $budget->category->delete();
    }

    public function test_budget_migration_has_expected_columns_indexes_foreign_key_and_rolls_back(): void
    {
        $this->assertTrue(Schema::hasColumns('budgets', [
            'id', 'user_id', 'category_id', 'currency', 'period_start', 'period_end', 'amount_limit', 'created_at', 'updated_at',
        ]));
        $indexes = Schema::getIndexes('budgets');
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['user_id', 'category_id', 'period_start', 'currency']));
        $this->assertTrue(Schema::hasIndex('budgets', ['user_id', 'period_start', 'period_end']));
        $this->assertTrue(Schema::hasIndex('budgets', ['category_id', 'user_id']));

        $migration = require database_path('migrations/2026_11_30_150051_create_budgets_table.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('budgets'));
        $migration->up();
        $this->assertTrue(Schema::hasTable('budgets'));
    }

    /** @param array<string, mixed> $overrides @return array<string, mixed> */
    private function validInput(Category $category, array $overrides = []): array
    {
        return [
            'category_id' => $category->id,
            'currency' => 'RON',
            'period_start' => '2026-01-01',
            'period_end' => '2026-01-31',
            'amount_limit' => '250.00',
            ...$overrides,
        ];
    }

    /** @param array<string, mixed> $overrides */
    private function createBudget(User $user, ?Category $category = null, array $overrides = []): Budget
    {
        $category ??= Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);

        return Budget::query()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'currency' => 'RON',
            'period_start' => '2026-01-01',
            'period_end' => '2026-01-31',
            'amount_limit' => '250.0000',
            ...$overrides,
        ]);
    }

    private function createTransaction(User $user, Category $category, string $amount, string $date, TransactionType $type = TransactionType::Expense): Transaction
    {
        return Transaction::factory()->for($user)->create([
            'category_id' => $category->id,
            'transaction_type' => $type,
            'amount' => $amount,
            'transaction_date' => $date,
        ]);
    }
}

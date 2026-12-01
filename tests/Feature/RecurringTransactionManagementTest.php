<?php

namespace Tests\Feature;

use App\Enums\RecurrenceFrequency;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\User;
use App\Support\RecurrenceSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RecurringTransactionManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_users_can_create_income_and_expense_recurring_rules(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['currency' => 'EUR']);
        $incomeCategory = Category::factory()->for($user)->create(['category_type' => 'income']);
        $expenseCategory = Category::factory()->for($user)->create(['category_type' => 'expense']);

        foreach ([
            [TransactionType::Income, $incomeCategory],
            [TransactionType::Expense, $expenseCategory],
        ] as [$type, $category]) {
            $this->actingAs($user)->post(route('recurring-transactions.store'), [
                ...$this->validInput($account),
                'transaction_type' => $type->value,
                'category_id' => $category->id,
            ])->assertRedirect();
        }

        $this->assertDatabaseHas('recurring_transactions', ['user_id' => $user->id, 'transaction_type' => 'income', 'category_id' => $incomeCategory->id, 'amount' => '10.25']);
        $this->assertDatabaseHas('recurring_transactions', ['user_id' => $user->id, 'transaction_type' => 'expense', 'category_id' => $expenseCategory->id, 'amount' => '10.25']);
        $this->assertDatabaseHas('recurring_transactions', ['user_id' => $user->id, 'next_execution_date' => '2026-01-31', 'is_active' => true]);
    }

    public static function validFrequencies(): array
    {
        return [
            'daily' => [RecurrenceFrequency::Daily],
            'weekly' => [RecurrenceFrequency::Weekly],
            'monthly' => [RecurrenceFrequency::Monthly],
            'yearly' => [RecurrenceFrequency::Yearly],
        ];
    }

    #[DataProvider('validFrequencies')]
    public function test_each_approved_frequency_is_accepted(RecurrenceFrequency $frequency): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();

        $this->actingAs($user)->post(route('recurring-transactions.store'), [
            ...$this->validInput($account),
            'frequency' => $frequency->value,
        ])->assertRedirect();

        $this->assertDatabaseHas('recurring_transactions', ['user_id' => $user->id, 'frequency' => $frequency->value]);
    }

    public function test_frequency_interval_and_calendar_dates_are_validated(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();

        $invalidInputs = [
            ['field' => 'transaction_type', 'value' => 'transfer'],
            ['field' => 'frequency', 'value' => 'biweekly'],
            ['field' => 'interval', 'value' => '0'],
            ['field' => 'interval', 'value' => '65536'],
            ['field' => 'amount', 'value' => '0'],
            ['field' => 'amount', 'value' => '-1.00'],
            ['field' => 'start_date', 'value' => '31.01.2026'],
            ['field' => 'end_date', 'value' => '2026-01-30'],
        ];

        foreach ($invalidInputs as $invalidInput) {
            $payload = [...$this->validInput($account), $invalidInput['field'] => $invalidInput['value']];

            $this->actingAs($user)
                ->post(route('recurring-transactions.store'), $payload)
                ->assertSessionHasErrors($invalidInput['field']);
        }

        $this->assertSame(0, $user->recurringTransactions()->count());
    }

    public function test_amount_precision_uses_the_selected_accounts_currency_registry(): void
    {
        $user = User::factory()->create();
        $jpyAccount = Account::factory()->for($user)->create(['currency' => 'JPY']);
        $kwdAccount = Account::factory()->for($user)->create(['currency' => 'KWD']);

        $this->actingAs($user)->post(route('recurring-transactions.store'), [
            ...$this->validInput($jpyAccount),
            'amount' => '10.1',
        ])->assertSessionHasErrors('amount');

        $this->post(route('recurring-transactions.store'), [
            ...$this->validInput($kwdAccount),
            'amount' => '10.125',
        ])->assertRedirect();

        $this->assertSame('10.1250', $user->recurringTransactions()->firstOrFail()->amount);
    }

    public function test_account_and_category_must_belong_to_the_user_and_match_transaction_type(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $ownAccount = Account::factory()->for($owner)->create();
        $foreignAccount = Account::factory()->for($otherUser)->create();
        $foreignCategory = Category::factory()->for($otherUser)->create(['category_type' => 'expense']);
        $incomeCategory = Category::factory()->for($owner)->create(['category_type' => 'income']);

        $this->actingAs($owner)->post(route('recurring-transactions.store'), [
            ...$this->validInput($foreignAccount),
        ])->assertSessionHasErrors('account_id');

        $this->post(route('recurring-transactions.store'), [
            ...$this->validInput($ownAccount),
            'category_id' => $foreignCategory->id,
        ])->assertSessionHasErrors('category_id');

        $this->post(route('recurring-transactions.store'), [
            ...$this->validInput($ownAccount),
            'transaction_type' => 'expense',
            'category_id' => $incomeCategory->id,
        ])->assertSessionHasErrors('category_id');

        $inactiveAccount = Account::factory()->for($owner)->create(['is_active' => false]);
        $this->post(route('recurring-transactions.store'), $this->validInput($inactiveAccount))->assertSessionHasErrors('account_id');
    }

    public function test_lists_and_details_are_scoped_and_rules_can_be_deactivated(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $ownedRule = RecurringTransaction::factory()->for($owner)->create(['description' => 'Regula mea']);
        $foreignRule = RecurringTransaction::factory()->for($otherUser)->create(['description' => 'Regulă privată']);

        $this->actingAs($owner)
            ->get(route('recurring-transactions.index'))
            ->assertOk()
            ->assertSee('Regula mea')
            ->assertDontSee('Regulă privată');

        $this->get(route('recurring-transactions.show', $foreignRule))->assertNotFound();
        $this->patch(route('recurring-transactions.deactivate', $foreignRule))->assertNotFound();

        $this->patch(route('recurring-transactions.deactivate', $ownedRule))
            ->assertRedirect(route('recurring-transactions.show', $ownedRule));

        $this->assertDatabaseHas('recurring_transactions', ['id' => $ownedRule->id, 'is_active' => false]);
        $this->assertFalse(RecurringTransaction::eligibleForExecutionOn('2026-02-01')->whereKey($ownedRule->id)->exists());
        $this->assertFalse($owner->can('delete', $ownedRule));
        $this->assertFalse($owner->can('forceDelete', $ownedRule));
        $this->assertSame([], collect(app('router')->getRoutes())->filter(fn ($route): bool => in_array('DELETE', $route->methods(), true) && str_starts_with($route->uri(), 'recurring-transactions'))->all());
    }

    public function test_eloquent_relationships_and_decimal_and_date_casts_are_preserved(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $category = Category::factory()->for($user)->create(['category_type' => 'expense']);
        $rule = RecurringTransaction::factory()->for($user)->create([
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => '125.50',
            'start_date' => '2026-01-31',
            'next_execution_date' => '2026-01-31',
        ]);

        $this->assertTrue($rule->user->is($user));
        $this->assertTrue($rule->account->is($account));
        $this->assertTrue($rule->category->is($category));
        $this->assertTrue($user->recurringTransactions->contains('id', $rule->id));
        $this->assertTrue($account->recurringTransactions->contains('id', $rule->id));
        $this->assertTrue($category->recurringTransactions->contains('id', $rule->id));
        $this->assertSame('125.5000', $rule->amount);
        $this->assertInstanceOf(CarbonImmutable::class, $rule->start_date);
        $this->assertSame('2026-01-31', $rule->start_date->toDateString());
    }

    public function test_database_composite_foreign_keys_enforce_account_owner_and_category_type(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherAccount = Account::factory()->for($otherUser)->create();

        $this->expectException(QueryException::class);
        DB::table('recurring_transactions')->insert($this->databaseRow($owner->id, $otherAccount->id));
    }

    public function test_database_composite_foreign_key_rejects_a_category_owned_by_another_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $foreignCategory = Category::factory()->for($otherUser)->create(['category_type' => 'expense']);

        $this->expectException(QueryException::class);
        DB::table('recurring_transactions')->insert($this->databaseRow($user->id, $account->id, $foreignCategory->id));
    }

    public function test_database_composite_foreign_key_rejects_a_category_of_a_different_type(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $incomeCategory = Category::factory()->for($user)->create(['category_type' => 'income']);

        $this->expectException(QueryException::class);
        DB::table('recurring_transactions')->insert($this->databaseRow($user->id, $account->id, $incomeCategory->id, 'expense'));
    }

    public function test_monthly_schedule_keeps_the_start_day_anchor(): void
    {
        $schedule = app(RecurrenceSchedule::class);

        $february = $schedule->nextAfter('2026-01-31', '2026-01-31', RecurrenceFrequency::Monthly, 1);
        $march = $schedule->nextAfter($february, '2026-01-31', RecurrenceFrequency::Monthly, 1);

        $this->assertSame('2026-02-28', $february);
        $this->assertSame('2026-03-31', $march);
    }

    public function test_yearly_schedule_returns_to_february_29_in_leap_years(): void
    {
        $schedule = app(RecurrenceSchedule::class);
        $february2025 = $schedule->nextAfter('2024-02-29', '2024-02-29', RecurrenceFrequency::Yearly, 1);
        $february2026 = $schedule->nextAfter($february2025, '2024-02-29', RecurrenceFrequency::Yearly, 1);
        $february2027 = $schedule->nextAfter($february2026, '2024-02-29', RecurrenceFrequency::Yearly, 1);
        $february2028 = $schedule->nextAfter($february2027, '2024-02-29', RecurrenceFrequency::Yearly, 1);

        $this->assertSame('2025-02-28', $february2025);
        $this->assertSame('2026-02-28', $february2026);
        $this->assertSame('2027-02-28', $february2027);
        $this->assertSame('2028-02-29', $february2028);
    }

    public function test_daily_weekly_intervals_and_end_date_are_respected(): void
    {
        $schedule = app(RecurrenceSchedule::class);

        $this->assertSame('2026-01-04', $schedule->nextAfter('2026-01-01', '2026-01-01', RecurrenceFrequency::Daily, 3));
        $this->assertSame('2026-01-15', $schedule->nextAfter('2026-01-01', '2026-01-01', RecurrenceFrequency::Weekly, 2));
        $this->assertNull($schedule->nextAfter('2026-02-28', '2026-01-31', RecurrenceFrequency::Monthly, 1, '2026-02-28'));
    }

    public function test_current_date_uses_the_users_timezone_and_date_arithmetic_ignores_dst(): void
    {
        CarbonImmutable::setTestNow('2026-11-30 23:30:00 UTC');

        try {
            $user = User::factory()->make(['timezone' => 'Pacific/Kiritimati']);
            $schedule = app(RecurrenceSchedule::class);

            $this->assertSame('2026-12-01', $schedule->todayFor($user));
            $this->assertSame('2026-03-29', $schedule->nextAfter('2026-03-28', '2026-03-28', RecurrenceFrequency::Daily, 1));
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_migration_has_required_indexes_and_rolls_back_cleanly(): void
    {
        $indexes = Schema::getIndexes('recurring_transactions');
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['id', 'user_id']));
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['id', 'user_id', 'transaction_type']));
        $this->assertTrue(Schema::hasIndex('recurring_transactions', ['user_id', 'is_active', 'next_execution_date']));

        $migration = require database_path('migrations/2026_11_30_133112_create_recurring_transactions_table.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('recurring_transactions'));
        $migration->up();
        $this->assertTrue(Schema::hasColumns('recurring_transactions', [
            'user_id', 'account_id', 'category_id', 'transaction_type', 'amount', 'frequency', 'interval',
            'start_date', 'end_date', 'next_execution_date', 'description', 'notes', 'is_active',
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    private function validInput(Account $account): array
    {
        return [
            'account_id' => $account->id,
            'category_id' => null,
            'transaction_type' => 'expense',
            'amount' => '10.25',
            'frequency' => 'monthly',
            'interval' => '1',
            'start_date' => '2026-01-31',
            'end_date' => null,
            'description' => 'Plată recurentă',
            'notes' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function databaseRow(int $userId, int $accountId, ?int $categoryId = null, string $type = 'expense'): array
    {
        return [
            'user_id' => $userId,
            'account_id' => $accountId,
            'category_id' => $categoryId,
            'transaction_type' => $type,
            'amount' => '10.0000',
            'frequency' => 'monthly',
            'interval' => 1,
            'start_date' => '2026-01-01',
            'end_date' => null,
            'next_execution_date' => '2026-01-01',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}

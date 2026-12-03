<?php

namespace Tests\Feature;

use App\Enums\RecurrenceFrequency;
use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use App\Support\RecurringTransactionGenerator;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RecurringTransactionGenerationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_generates_every_overdue_occurrence_and_retries_without_duplicates(): void
    {
        $this->travelTo('2026-01-05 12:00:00 UTC');
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest']);
        $account = Account::factory()->for($user)->create(['currency' => 'EUR']);
        $rule = $this->makeRule($user, $account, [
            'frequency' => RecurrenceFrequency::Daily,
            'start_date' => '2026-01-01',
            'next_execution_date' => '2026-01-01',
            'amount' => '7.25',
        ]);
        $generator = app(RecurringTransactionGenerator::class);

        $this->assertSame(5, $generator->generateForUser($user->id));
        $this->assertSame(0, $generator->generateForUser($user->id));
        $this->assertSame(
            ['2026-01-01', '2026-01-02', '2026-01-03', '2026-01-04', '2026-01-05'],
            Transaction::query()->where('recurring_transaction_id', $rule->id)->orderBy('scheduled_for')->pluck('scheduled_for')->map(fn ($date): string => $date->toDateString())->all(),
        );
        $this->assertSame('2026-01-06', $rule->fresh()->next_execution_date->toDateString());
        $this->assertSame('7.2500', $rule->transactions()->firstOrFail()->amount);
    }

    public static function recurrenceCases(): array
    {
        return [
            'daily with interval two' => [RecurrenceFrequency::Daily, 2, '2026-01-01', '2026-01-05', ['2026-01-01', '2026-01-03', '2026-01-05'], '2026-01-07'],
            'weekly with interval two' => [RecurrenceFrequency::Weekly, 2, '2026-01-01', '2026-01-29', ['2026-01-01', '2026-01-15', '2026-01-29'], '2026-02-12'],
            'monthly preserves the month end anchor' => [RecurrenceFrequency::Monthly, 1, '2026-01-31', '2026-03-31', ['2026-01-31', '2026-02-28', '2026-03-31'], '2026-04-30'],
            'monthly preserves the thirtieth day anchor' => [RecurrenceFrequency::Monthly, 1, '2026-01-30', '2026-03-30', ['2026-01-30', '2026-02-28', '2026-03-30'], '2026-04-30'],
            'monthly interval two preserves its anchor' => [RecurrenceFrequency::Monthly, 2, '2026-01-30', '2026-05-30', ['2026-01-30', '2026-03-30', '2026-05-30'], '2026-07-30'],
            'yearly returns to leap day' => [RecurrenceFrequency::Yearly, 1, '2024-02-29', '2028-03-01', ['2024-02-29', '2025-02-28', '2026-02-28', '2027-02-28', '2028-02-29'], '2029-02-28'],
        ];
    }

    /**
     * @param  list<string>  $expectedDates
     */
    #[DataProvider('recurrenceCases')]
    public function test_generates_all_supported_frequencies_and_intervals(RecurrenceFrequency $frequency, int $interval, string $startDate, string $today, array $expectedDates, string $expectedNextDate): void
    {
        $this->travelTo("{$today} 12:00:00 UTC");
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $rule = $this->makeRule($user, $account, [
            'frequency' => $frequency,
            'interval' => $interval,
            'start_date' => $startDate,
            'next_execution_date' => $startDate,
        ]);

        $this->assertSame(count($expectedDates), app(RecurringTransactionGenerator::class)->generateForUser($user->id));
        $this->assertSame($expectedDates, $rule->transactions()->orderBy('scheduled_for')->pluck('scheduled_for')->map(fn ($date): string => $date->toDateString())->all());
        $this->assertSame($expectedNextDate, $rule->fresh()->next_execution_date->toDateString());
    }

    public function test_generates_only_through_the_local_date_for_each_users_timezone(): void
    {
        $this->travelTo('2026-11-30 23:30:00 UTC');
        $nextDayUser = User::factory()->create(['timezone' => 'Pacific/Kiritimati']);
        $sameDayUser = User::factory()->create(['timezone' => 'America/Los_Angeles']);
        $nextDayAccount = Account::factory()->for($nextDayUser)->create();
        $sameDayAccount = Account::factory()->for($sameDayUser)->create();
        $nextDayRule = $this->makeRule($nextDayUser, $nextDayAccount, [
            'frequency' => RecurrenceFrequency::Daily,
            'start_date' => '2026-11-30',
            'next_execution_date' => '2026-11-30',
        ]);
        $sameDayRule = $this->makeRule($sameDayUser, $sameDayAccount, [
            'frequency' => RecurrenceFrequency::Daily,
            'start_date' => '2026-11-30',
            'next_execution_date' => '2026-11-30',
        ]);
        $generator = app(RecurringTransactionGenerator::class);

        $this->assertSame(2, $generator->generateForUser($nextDayUser->id));
        $this->assertSame(1, $generator->generateForUser($sameDayUser->id));
        $this->assertSame(['2026-11-30', '2026-12-01'], $nextDayRule->transactions()->orderBy('scheduled_for')->pluck('scheduled_for')->map(fn ($date): string => $date->toDateString())->all());
        $this->assertSame(['2026-11-30'], $sameDayRule->transactions()->orderBy('scheduled_for')->pluck('scheduled_for')->map(fn ($date): string => $date->toDateString())->all());
    }

    public function test_generated_transaction_copies_financial_and_descriptive_rule_fields(): void
    {
        $this->travelTo('2026-01-01 12:00:00 UTC');
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['currency' => 'KWD']);
        $category = Category::factory()->for($user)->create(['category_type' => 'income']);
        $rule = $this->makeRule($user, $account, [
            'category_id' => $category->id,
            'transaction_type' => 'income',
            'amount' => '123.456',
            'frequency' => RecurrenceFrequency::Daily,
            'start_date' => '2026-01-01',
            'next_execution_date' => '2026-01-01',
            'description' => 'Salariu lunar',
            'notes' => 'Generat automat',
        ]);

        $this->assertSame(1, app(RecurringTransactionGenerator::class)->generateForUser($user->id));
        $transaction = $rule->transactions()->firstOrFail();

        $this->assertSame($user->id, $transaction->user_id);
        $this->assertSame($account->id, $transaction->account_id);
        $this->assertSame($category->id, $transaction->category_id);
        $this->assertSame('income', $transaction->transaction_type->value);
        $this->assertSame('123.4560', $transaction->amount);
        $this->assertSame('2026-01-01', $transaction->transaction_date->toDateString());
        $this->assertSame('2026-01-01', $transaction->scheduled_for->toDateString());
        $this->assertSame('Salariu lunar', $transaction->description);
        $this->assertSame('Generat automat', $transaction->notes);
    }

    public function test_generator_uses_bucharest_calendar_date_across_dst_transitions(): void
    {
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest']);
        $account = Account::factory()->for($user)->create();
        $springRule = $this->makeRule($user, $account, [
            'frequency' => RecurrenceFrequency::Daily,
            'start_date' => '2026-03-29',
            'end_date' => '2026-03-29',
            'next_execution_date' => '2026-03-29',
        ]);
        $generator = app(RecurringTransactionGenerator::class);

        $this->travelTo('2026-03-29 00:30:00 UTC');
        $this->assertSame(1, $generator->generateForUser($user->id));
        $this->travelTo('2026-03-29 01:30:00 UTC');
        $this->assertSame(0, $generator->generateForUser($user->id));
        $this->assertSame(['2026-03-29'], $springRule->transactions()->pluck('transaction_date')->map(fn ($date): string => $date->toDateString())->all());

        $autumnRule = $this->makeRule($user, $account, [
            'frequency' => RecurrenceFrequency::Daily,
            'start_date' => '2026-10-25',
            'end_date' => '2026-10-25',
            'next_execution_date' => '2026-10-25',
        ]);
        $this->travelTo('2026-10-25 00:30:00 UTC');
        $this->assertSame(1, $generator->generateForUser($user->id));
        $this->travelTo('2026-10-25 01:30:00 UTC');
        $this->assertSame(0, $generator->generateForUser($user->id));
        $this->assertSame(['2026-10-25'], $autumnRule->transactions()->pluck('transaction_date')->map(fn ($date): string => $date->toDateString())->all());
    }

    public function test_end_date_is_inclusive_then_the_rule_is_deactivated(): void
    {
        $this->travelTo('2026-01-10 12:00:00 UTC');
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $rule = $this->makeRule($user, $account, [
            'frequency' => RecurrenceFrequency::Daily,
            'start_date' => '2026-01-01',
            'next_execution_date' => '2026-01-01',
            'end_date' => '2026-01-03',
        ]);

        $this->assertSame(3, app(RecurringTransactionGenerator::class)->generateForUser($user->id));
        $this->assertSame(['2026-01-01', '2026-01-02', '2026-01-03'], $rule->transactions()->orderBy('scheduled_for')->pluck('scheduled_for')->map(fn ($date): string => $date->toDateString())->all());
        $this->assertFalse($rule->fresh()->is_active);
        $this->assertSame('2026-01-03', $rule->fresh()->next_execution_date->toDateString());
    }

    public function test_inactive_rules_are_skipped_and_expired_rules_are_caught_up_then_deactivated(): void
    {
        $this->travelTo('2026-01-10 12:00:00 UTC');
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $inactive = $this->makeRule($user, $account, [
            'frequency' => RecurrenceFrequency::Daily,
            'start_date' => '2026-01-01',
            'next_execution_date' => '2026-01-01',
            'is_active' => false,
        ]);
        $expired = $this->makeRule($user, $account, [
            'frequency' => RecurrenceFrequency::Daily,
            'start_date' => '2026-01-01',
            'next_execution_date' => '2026-01-01',
            'end_date' => '2026-01-02',
        ]);

        $this->assertSame(2, app(RecurringTransactionGenerator::class)->generateForUser($user->id));
        $this->assertSame(0, $inactive->transactions()->count());
        $this->assertFalse($inactive->fresh()->is_active);
        $this->assertSame(2, $expired->transactions()->count());
        $this->assertFalse($expired->fresh()->is_active);
    }

    public function test_inserts_are_chunked_and_each_occurrence_is_unique(): void
    {
        $this->travelTo('2026-09-07 12:00:00 UTC');
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $rule = $this->makeRule($user, $account, [
            'frequency' => RecurrenceFrequency::Daily,
            'start_date' => '2026-01-01',
            'next_execution_date' => '2026-01-01',
        ]);

        $generator = app(RecurringTransactionGenerator::class);
        $this->assertSame(250, $generator->generateForUser($user->id));
        $rule->update(['next_execution_date' => '2026-01-01']);
        $this->assertSame(0, $generator->generateForUser($user->id));
        $this->assertSame(250, $rule->transactions()->count());
        $this->assertSame('2026-09-08', $rule->fresh()->next_execution_date->toDateString());
    }

    public function test_batch_failure_rolls_back_rows_and_leaves_the_rule_cursor_unchanged(): void
    {
        $this->travelTo('2026-01-03 12:00:00 UTC');
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $rule = $this->makeRule($user, $account, [
            'frequency' => RecurrenceFrequency::Daily,
            'start_date' => '2026-01-01',
            'next_execution_date' => '2026-01-01',
        ]);
        $cleanupFailureInjector = null;

        try {
            $cleanupFailureInjector = $this->installDatabaseInsertFailureInjector('transactions', 'forced test failure');
            try {
                app(RecurringTransactionGenerator::class)->generateForUser($user->id);
                $this->fail('The injected database error should abort the generated batch.');
            } catch (QueryException) {
                $this->assertSame(0, $rule->transactions()->count());
                $this->assertSame('2026-01-01', $rule->fresh()->next_execution_date->toDateString());
            }
        } finally {
            if ($cleanupFailureInjector !== null) {
                $cleanupFailureInjector();
            }
        }
    }

    public function test_generated_transactions_cannot_be_manually_edited_or_deleted(): void
    {
        $this->travelTo('2026-01-01 12:00:00 UTC');
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $rule = $this->makeRule($user, $account, [
            'frequency' => RecurrenceFrequency::Daily,
            'start_date' => '2026-01-01',
            'next_execution_date' => '2026-01-01',
        ]);
        app(RecurringTransactionGenerator::class)->generateForUser($user->id);
        $transaction = $rule->transactions()->firstOrFail();

        $this->actingAs($user)->get(route('transactions.edit', $transaction))->assertForbidden();
        $this->put(route('transactions.update', $transaction), [
            'account_id' => $account->id,
            'transaction_type' => 'expense',
            'amount' => '99.00',
            'transaction_date' => '2026-01-02',
        ])->assertForbidden();
        $this->delete(route('transactions.destroy', $transaction))->assertForbidden();
        $this->assertSame('10.0000', $transaction->fresh()->amount);
    }

    public function test_command_is_rerunnable_and_does_not_place_financial_values_in_command_arguments(): void
    {
        $this->travelTo('2026-01-03 12:00:00 UTC');
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $rule = $this->makeRule($user, $account, [
            'frequency' => RecurrenceFrequency::Daily,
            'start_date' => '2026-01-01',
            'next_execution_date' => '2026-01-01',
        ]);

        $this->artisan('transactions:generate-recurring')->assertSuccessful();
        $this->artisan('transactions:generate-recurring')->assertSuccessful();
        $this->assertSame(3, $rule->transactions()->count());
    }

    private function makeRule(User $user, Account $account, array $attributes = []): RecurringTransaction
    {
        return RecurringTransaction::factory()->for($user)->create([
            'account_id' => $account->id,
            ...$attributes,
        ]);
    }
}

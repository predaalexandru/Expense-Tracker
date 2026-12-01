<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TransactionManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_users_can_create_manual_income_and_expense_transactions(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['currency' => 'EUR']);
        $incomeCategory = Category::factory()->for($user)->create(['category_type' => 'income']);
        $expenseCategory = Category::factory()->for($user)->create(['category_type' => 'expense']);

        foreach ([
            [TransactionType::Income, $incomeCategory],
            [TransactionType::Expense, $expenseCategory],
        ] as [$type, $category]) {
            $this->actingAs($user)->post(route('transactions.store'), [
                ...$this->validInput($account),
                'transaction_type' => $type->value,
                'category_id' => $category->id,
                'recurring_transaction_id' => 999999,
                'scheduled_for' => '2026-01-01',
            ])->assertRedirect();
        }

        $this->assertDatabaseHas('transactions', ['user_id' => $user->id, 'transaction_type' => 'income', 'category_id' => $incomeCategory->id, 'amount' => '12.34', 'recurring_transaction_id' => null, 'scheduled_for' => null]);
        $this->assertDatabaseHas('transactions', ['user_id' => $user->id, 'transaction_type' => 'expense', 'category_id' => $expenseCategory->id]);
    }

    public function test_transaction_amount_must_follow_account_currency_precision(): void
    {
        $user = User::factory()->create();
        $jpyAccount = Account::factory()->for($user)->create(['currency' => 'JPY']);
        $kwdAccount = Account::factory()->for($user)->create(['currency' => 'KWD']);

        $this->actingAs($user)->post(route('transactions.store'), [
            ...$this->validInput($jpyAccount),
            'amount' => '25.1',
        ])->assertSessionHasErrors('amount');

        $this->post(route('transactions.store'), [
            ...$this->validInput($kwdAccount),
            'amount' => '25.125',
        ])->assertRedirect();

        $this->assertSame('25.1250', $user->transactions()->firstOrFail()->amount);
    }

    public function test_account_category_type_and_manual_origin_fields_are_validated(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $account = Account::factory()->for($owner)->create();
        $foreignAccount = Account::factory()->for($other)->create();
        $incomeCategory = Category::factory()->for($owner)->create(['category_type' => 'income']);

        $this->actingAs($owner)->post(route('transactions.store'), $this->validInput($foreignAccount))->assertSessionHasErrors('account_id');
        $this->post(route('transactions.store'), [
            ...$this->validInput($account),
            'category_id' => $incomeCategory->id,
        ])->assertSessionHasErrors('category_id');

        $this->post(route('transactions.store'), [
            ...$this->validInput($account),
            'transaction_type' => 'transfer',
            'recurring_transaction_id' => 5,
            'scheduled_for' => '2026-01-01',
        ])->assertSessionHasErrors('transaction_type');

        foreach (['0', '-1.00'] as $invalidAmount) {
            $this->post(route('transactions.store'), [
                ...$this->validInput($account),
                'amount' => $invalidAmount,
            ])->assertSessionHasErrors('amount');
        }

        $this->assertSame(0, $owner->transactions()->count());
    }

    public function test_user_can_list_view_edit_and_delete_only_manual_transactions(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $account = Account::factory()->for($owner)->create();
        $manual = Transaction::factory()->for($owner)->create(['account_id' => $account->id, 'description' => 'Cheltuiala mea']);
        $foreign = Transaction::factory()->for($other)->create(['description' => 'Tranzactie privata']);

        $this->actingAs($owner)->get(route('transactions.index'))->assertOk()->assertSee('Cheltuiala mea')->assertDontSee('Tranzactie privata');
        $this->get(route('transactions.show', $foreign))->assertNotFound();
        $this->put(route('transactions.update', $foreign), $this->validInput($account))->assertNotFound();
        $this->delete(route('transactions.destroy', $foreign))->assertNotFound();

        $this->get(route('transactions.edit', $manual))->assertOk();
        $this->put(route('transactions.update', $manual), [
            ...$this->validInput($account),
            'description' => 'Corectată',
        ])->assertRedirect(route('transactions.show', $manual));
        $this->assertDatabaseHas('transactions', ['id' => $manual->id, 'description' => 'Corectată']);

        $this->delete(route('transactions.destroy', $manual))->assertRedirect(route('transactions.index'));
        $this->assertModelMissing($manual);
    }

    public function test_filters_are_scoped_to_the_owner_and_requested_period(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $category = Category::factory()->for($user)->create(['category_type' => 'expense']);
        Transaction::factory()->for($user)->create(['account_id' => $account->id, 'category_id' => $category->id, 'transaction_date' => '2026-01-15', 'description' => 'În interval']);
        Transaction::factory()->for($user)->create(['account_id' => $account->id, 'transaction_date' => '2025-12-31', 'description' => 'În afara intervalului']);
        Transaction::factory()->for($other)->create(['description' => 'Alt proprietar']);

        $this->actingAs($user)->get(route('transactions.index', [
            'type' => 'expense',
            'account_id' => $account->id,
            'category_id' => $category->id,
            'from_date' => '2026-01-01',
            'to_date' => '2026-01-31',
        ]))->assertOk()->assertSee('În interval')->assertDontSee('În afara intervalului')->assertDontSee('Alt proprietar');
    }

    public function test_eloquent_relationships_and_decimal_safe_cast_are_available(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $category = Category::factory()->for($user)->create(['category_type' => 'expense']);
        $transaction = Transaction::factory()->for($user)->create([
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => '55.50',
        ]);

        $this->assertTrue($transaction->user->is($user));
        $this->assertTrue($transaction->account->is($account));
        $this->assertTrue($transaction->category->is($category));
        $this->assertTrue($user->transactions->contains('id', $transaction->id));
        $this->assertTrue($account->transactions->contains('id', $transaction->id));
        $this->assertTrue($category->transactions->contains('id', $transaction->id));
        $this->assertSame('55.5000', $transaction->amount);
        $this->assertFalse($transaction->isGenerated());
    }

    public function test_database_foreign_keys_restrict_other_owners_and_wrong_category_types(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $account = Account::factory()->for($owner)->create();
        $foreignAccount = Account::factory()->for($other)->create();
        $incomeCategory = Category::factory()->for($owner)->create(['category_type' => 'income']);

        try {
            DB::table('transactions')->insert($this->databaseRow($owner->id, $foreignAccount->id));
            $this->fail('The account owner composite foreign key must reject another user account.');
        } catch (QueryException) {
            $this->assertSame(0, $owner->transactions()->count());
        }

        try {
            DB::table('transactions')->insert($this->databaseRow($owner->id, $account->id, $incomeCategory->id, 'expense'));
            $this->fail('The category type composite foreign key must reject a mismatched category.');
        } catch (QueryException) {
            $this->assertSame(0, $owner->transactions()->count());
        }
    }

    public function test_recurring_transaction_foreign_key_rejects_another_users_rule(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $foreignRule = RecurringTransaction::factory()->for($otherUser)->create();

        $this->expectException(QueryException::class);
        DB::table('transactions')->insert($this->databaseRow(
            $user->id,
            $account->id,
            recurringId: $foreignRule->id,
            scheduledFor: '2026-01-01',
        ));
    }

    public function test_database_unique_key_rejects_duplicate_generated_occurrences(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $rule = RecurringTransaction::factory()->for($user)->create(['account_id' => $account->id]);
        $row = $this->databaseRow($user->id, $account->id, recurringId: $rule->id, scheduledFor: '2026-01-01');
        DB::table('transactions')->insert($row);

        $this->expectException(QueryException::class);
        DB::table('transactions')->insert($row);
    }

    public function test_transactions_restrict_deleting_their_category_or_recurring_rule(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $category = Category::factory()->for($user)->create(['category_type' => 'expense']);
        $recurringRule = RecurringTransaction::factory()->for($user)->create(['account_id' => $account->id]);
        $generated = DB::table('transactions')->insertGetId($this->databaseRow(
            $user->id,
            $account->id,
            $category->id,
            'expense',
            $recurringRule->id,
            '2026-01-01',
        ));

        try {
            $category->delete();
            $this->fail('A category referenced by a transaction must be restricted from deletion.');
        } catch (QueryException) {
            $this->assertModelExists($category->fresh());
        }

        try {
            $recurringRule->delete();
            $this->fail('A recurring rule referenced by generated transactions must be restricted from deletion.');
        } catch (QueryException) {
            $this->assertModelExists($recurringRule->fresh());
        }

        $this->assertDatabaseHas('transactions', ['id' => $generated, 'scheduled_for' => '2026-01-01']);
    }

    public function test_transaction_schema_has_unique_occurrence_key_and_migration_rolls_back(): void
    {
        $indexes = Schema::getIndexes('transactions');
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['recurring_transaction_id', 'scheduled_for']));
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['id', 'user_id', 'transaction_type']));
        $this->assertTrue(Schema::hasIndex('transactions', ['user_id', 'transaction_date']));

        $migration = require database_path('migrations/2026_11_30_135815_create_transactions_table.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('transactions'));
        $migration->up();
        $this->assertTrue(Schema::hasColumns('transactions', [
            'user_id', 'account_id', 'category_id', 'recurring_transaction_id', 'scheduled_for', 'transaction_type',
            'amount', 'transaction_date', 'description', 'notes', 'created_at', 'updated_at',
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
            'amount' => '12.34',
            'transaction_date' => '2026-01-15',
            'description' => 'Tranzacție de test',
            'notes' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function databaseRow(int $userId, int $accountId, ?int $categoryId = null, string $type = 'expense', ?int $recurringId = null, ?string $scheduledFor = null): array
    {
        return [
            'user_id' => $userId,
            'account_id' => $accountId,
            'category_id' => $categoryId,
            'recurring_transaction_id' => $recurringId,
            'scheduled_for' => $scheduledFor,
            'transaction_type' => $type,
            'amount' => '10.0000',
            'transaction_date' => $scheduledFor ?? '2026-01-01',
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}

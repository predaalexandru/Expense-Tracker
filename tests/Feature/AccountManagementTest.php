<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_different_users_can_create_their_own_accounts(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $this->actingAs($firstUser)->post(route('accounts.store'), [
            ...$this->validAccountInput(),
            'name' => 'Portofel personal',
        ])->assertRedirect();

        $this->actingAs($secondUser)->post(route('accounts.store'), [
            ...$this->validAccountInput(),
            'name' => 'Cont de economii',
            'account_type' => AccountType::Savings->value,
            'currency' => 'EUR',
        ])->assertRedirect();

        $this->assertDatabaseHas('accounts', [
            'user_id' => $firstUser->id,
            'name' => 'Portofel personal',
            'account_type' => 'cash',
            'currency' => 'RON',
            'opening_balance' => '0.0000',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('accounts', [
            'user_id' => $secondUser->id,
            'name' => 'Cont de economii',
            'account_type' => 'savings',
            'currency' => 'EUR',
        ]);
    }

    public static function validAccountTypesAndCurrencies(): array
    {
        return [
            'cash in RON' => [AccountType::Cash, 'RON', '125.50'],
            'bank in EUR' => [AccountType::Bank, 'EUR', '125.50'],
            'savings in USD' => [AccountType::Savings, 'USD', '125.50'],
            'credit card in JPY' => [AccountType::CreditCard, 'JPY', '-125'],
            'other in KWD' => [AccountType::Other, 'KWD', '125.500'],
        ];
    }

    #[DataProvider('validAccountTypesAndCurrencies')]
    public function test_account_creation_accepts_each_approved_type_and_supported_currency(AccountType $type, string $currency, string $openingBalance): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('accounts.store'), [
            ...$this->validAccountInput(),
            'account_type' => $type->value,
            'currency' => $currency,
            'opening_balance' => $openingBalance,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('accounts', [
            'user_id' => $user->id,
            'account_type' => $type->value,
            'currency' => $currency,
        ]);
    }

    public function test_account_listing_and_detail_hide_accounts_owned_by_other_users(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $ownedAccount = Account::factory()->for($owner)->create(['name' => 'Contul meu']);
        $otherAccount = Account::factory()->for($otherUser)->create(['name' => 'Cont privat']);

        $this->actingAs($owner)
            ->get(route('accounts.index'))
            ->assertOk()
            ->assertSee('Contul meu')
            ->assertDontSee('Cont privat');

        $this->get(route('accounts.show', $otherAccount))->assertNotFound();
        $this->assertDatabaseHas('accounts', ['id' => $ownedAccount->id, 'user_id' => $owner->id]);
    }

    public function test_user_can_edit_an_account_and_change_currency_and_opening_balance_before_activity(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create([
            'name' => 'Vechiul nume',
            'account_type' => AccountType::Cash,
            'currency' => 'RON',
            'opening_balance' => '125.00',
        ]);

        $this->actingAs($user)
            ->get(route('accounts.edit', $account))
            ->assertOk()
            ->assertSee('Editează contul')
            ->assertSee('name="currency"', false);

        $this->put(route('accounts.update', $account), [
            'name' => 'Economii',
            'account_type' => AccountType::Savings->value,
            'currency' => 'JPY',
            'opening_balance' => '1000',
        ])->assertRedirect(route('accounts.show', $account))
            ->assertSessionHas('status', 'account-updated');

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'user_id' => $user->id,
            'name' => 'Economii',
            'account_type' => 'savings',
            'currency' => 'JPY',
            'opening_balance' => '1000.0000',
        ]);
    }

    public function test_user_cannot_edit_another_users_account(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $account = Account::factory()->for($otherUser)->create();

        $this->actingAs($owner)
            ->get(route('accounts.edit', $account))
            ->assertNotFound();

        $this->put(route('accounts.update', $account), [
            'name' => 'Intrare neautorizată',
            'account_type' => AccountType::Bank->value,
            'currency' => 'RON',
            'opening_balance' => '0.00',
        ])->assertNotFound();

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'user_id' => $otherUser->id,
            'name' => $account->name,
        ]);
    }

    public function test_currency_and_opening_balance_cannot_change_after_any_financial_activity(): void
    {
        $user = User::factory()->create();
        $transactionAccount = Account::factory()->for($user)->create(['opening_balance' => '50.00']);
        Transaction::factory()->for($user)->create(['account_id' => $transactionAccount->id]);

        $outgoingAccount = Account::factory()->for($user)->create(['opening_balance' => '50.00']);
        $incomingAccount = Account::factory()->for($user)->create(['opening_balance' => '50.00']);
        $otherAccount = Account::factory()->for($user)->create();
        $user->transfers()->create([
            'source_account_id' => $outgoingAccount->id,
            'destination_account_id' => $otherAccount->id,
            'source_amount' => '1.00',
            'destination_amount' => '1.00',
            'exchange_rate' => '1.0000000000',
            'transfer_date' => '2026-01-01',
        ]);
        $user->transfers()->create([
            'source_account_id' => $otherAccount->id,
            'destination_account_id' => $incomingAccount->id,
            'source_amount' => '1.00',
            'destination_amount' => '1.00',
            'exchange_rate' => '1.0000000000',
            'transfer_date' => '2026-01-02',
        ]);

        $recurringAccount = Account::factory()->for($user)->create(['opening_balance' => '50.00']);
        $inactiveRule = RecurringTransaction::factory()->for($user)->create([
            'account_id' => $recurringAccount->id,
            'is_active' => false,
        ]);

        foreach ([$transactionAccount, $outgoingAccount, $incomingAccount, $recurringAccount] as $account) {
            $this->actingAs($user)
                ->from(route('accounts.edit', $account))
                ->put(route('accounts.update', $account), [
                    'name' => 'Nume permis',
                    'account_type' => AccountType::Bank->value,
                    'currency' => 'EUR',
                    'opening_balance' => '75.00',
                ])
                ->assertRedirect(route('accounts.edit', $account))
                ->assertSessionHasErrors(['currency', 'opening_balance']);

            $this->assertDatabaseHas('accounts', [
                'id' => $account->id,
                'name' => $account->name,
                'currency' => 'RON',
                'opening_balance' => '50.0000',
            ]);
        }

        $this->assertDatabaseHas('recurring_transactions', ['id' => $inactiveRule->id, 'is_active' => false]);
    }

    public function test_account_edit_rejects_an_opening_balance_with_invalid_precision_for_the_new_currency(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();

        $this->actingAs($user)
            ->from(route('accounts.edit', $account))
            ->put(route('accounts.update', $account), [
                'name' => 'Cont',
                'account_type' => AccountType::Cash->value,
                'currency' => 'JPY',
                'opening_balance' => '10.25',
            ])
            ->assertRedirect(route('accounts.edit', $account))
            ->assertSessionHasErrors('opening_balance');

        $this->assertDatabaseHas('accounts', ['id' => $account->id, 'currency' => 'RON']);
    }

    public function test_reactivating_an_account_does_not_reactivate_its_recurring_rules(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create([
            'name' => 'Cont inactiv',
            'account_type' => AccountType::Savings,
            'currency' => 'EUR',
            'opening_balance' => '123.4500',
            'is_active' => false,
        ]);
        $rule = RecurringTransaction::factory()->for($user)->create([
            'account_id' => $account->id,
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->get(route('accounts.show', $account))
            ->assertOk()
            ->assertSee('Reactivează contul');

        $this->patch(route('accounts.reactivate', $account))
            ->assertRedirect(route('accounts.show', $account))
            ->assertSessionHas('status', 'account-reactivated');

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'name' => 'Cont inactiv',
            'account_type' => 'savings',
            'currency' => 'EUR',
            'opening_balance' => '123.4500',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('recurring_transactions', ['id' => $rule->id, 'is_active' => false]);
    }

    public function test_unauthenticated_user_cannot_reactivate_an_account(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['is_active' => false]);

        $this->patch(route('accounts.reactivate', $account))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'user_id' => $user->id,
            'is_active' => false,
        ]);
    }

    public function test_user_cannot_reactivate_another_users_account(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $account = Account::factory()->for($otherUser)->create(['is_active' => false]);

        $this->actingAs($owner)
            ->patch(route('accounts.reactivate', $account))
            ->assertNotFound();

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'user_id' => $otherUser->id,
            'is_active' => false,
        ]);
    }

    public function test_account_creation_rejects_invalid_type_currency_and_opening_balance(): void
    {
        $user = User::factory()->create();
        $invalidInputs = [
            ['field' => 'account_type', 'value' => 'investment'],
            ['field' => 'currency', 'value' => 'GBP'],
            ['field' => 'opening_balance', 'value' => '12.345', 'currency' => 'RON'],
            ['field' => 'opening_balance', 'value' => '12.1', 'currency' => 'JPY'],
            ['field' => 'opening_balance', 'value' => '1000000000000000', 'currency' => 'KWD'],
        ];

        foreach ($invalidInputs as $invalidInput) {
            $payload = [
                ...$this->validAccountInput(),
                $invalidInput['field'] => $invalidInput['value'],
            ];

            if (isset($invalidInput['currency'])) {
                $payload['currency'] = $invalidInput['currency'];
            }

            $this->actingAs($user)
                ->post(route('accounts.store'), $payload)
                ->assertSessionHasErrors($invalidInput['field']);
        }

        $this->assertDatabaseCount('accounts', 0);
    }

    public function test_negative_initial_balance_is_saved_as_a_decimal_string(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('accounts.store'), [
            ...$this->validAccountInput(),
            'account_type' => AccountType::CreditCard->value,
            'currency' => 'KWD',
            'opening_balance' => '-123.456',
        ]);

        $response->assertRedirect();
        $account = $user->accounts()->firstOrFail();

        $this->assertSame('-123.4560', $account->opening_balance);
        $this->assertSame(AccountType::CreditCard, $account->account_type);
    }

    public function test_eloquent_relationships_keep_accounts_scoped_to_the_owner(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();

        $this->assertTrue($user->accounts->contains('id', $account->id));
        $this->assertTrue($account->user->is($user));
    }

    public function test_account_can_be_deactivated_without_being_deleted(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();

        $this->actingAs($user)
            ->patch(route('accounts.deactivate', $account))
            ->assertRedirect(route('accounts.show', $account));

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'user_id' => $user->id,
            'is_active' => false,
        ]);

        $this->delete(route('accounts.show', $account))->assertMethodNotAllowed();
        $this->assertModelExists($account->fresh());
    }

    public function test_account_with_an_active_recurring_rule_cannot_be_deactivated(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $rule = RecurringTransaction::factory()->for($user)->create(['account_id' => $account->id]);

        $this->actingAs($user)
            ->followingRedirects()
            ->patch(route('accounts.deactivate', $account))
            ->assertOk()
            ->assertSee('Dezactivează mai întâi toate regulile recurente asociate acestui cont.');

        $this->assertDatabaseHas('accounts', ['id' => $account->id, 'is_active' => true]);
        $this->assertDatabaseHas('recurring_transactions', ['id' => $rule->id, 'is_active' => true]);
    }

    public function test_account_can_be_deactivated_after_all_associated_rules_are_deactivated(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $firstRule = RecurringTransaction::factory()->for($user)->create(['account_id' => $account->id]);
        $secondRule = RecurringTransaction::factory()->for($user)->create(['account_id' => $account->id]);

        $this->actingAs($user)->patch(route('recurring-transactions.deactivate', $firstRule));
        $this->patch(route('recurring-transactions.deactivate', $secondRule));
        $this->patch(route('accounts.deactivate', $account))
            ->assertRedirect(route('accounts.show', $account))
            ->assertSessionHas('status', 'account-deactivated');

        $this->assertDatabaseHas('accounts', ['id' => $account->id, 'is_active' => false]);
    }

    public function test_another_users_active_recurring_rule_does_not_block_account_deactivation(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $ownedAccount = Account::factory()->for($owner)->create();
        $otherAccount = Account::factory()->for($otherUser)->create();
        $otherRule = RecurringTransaction::factory()->for($otherUser)->create(['account_id' => $otherAccount->id]);

        $this->actingAs($owner)
            ->patch(route('accounts.deactivate', $ownedAccount))
            ->assertRedirect(route('accounts.show', $ownedAccount))
            ->assertSessionHas('status', 'account-deactivated');

        $this->assertDatabaseHas('accounts', ['id' => $ownedAccount->id, 'is_active' => false]);
        $this->assertDatabaseHas('recurring_transactions', ['id' => $otherRule->id, 'is_active' => true]);
    }

    public function test_user_cannot_deactivate_another_users_account(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $account = Account::factory()->for($otherUser)->create();

        $this->actingAs($owner)
            ->patch(route('accounts.deactivate', $account))
            ->assertNotFound();

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'user_id' => $otherUser->id,
            'is_active' => true,
        ]);
    }

    public function test_user_with_an_account_cannot_be_deleted_outside_the_deletion_service(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();

        try {
            $user->delete();
            $this->fail('Deleting a User model directly must be blocked.');
        } catch (LogicException) {
            $this->assertModelExists($account->fresh());
            $this->assertModelExists($user);
        }
    }

    public function test_database_restricts_raw_user_deletion_while_financial_records_exist(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();

        try {
            DB::table('users')->where('id', $user->id)->delete();
            $this->fail('The database should restrict deletion while financial records exist.');
        } catch (QueryException) {
            $this->assertModelExists($account);
            $this->assertModelExists($user);
        }
    }

    public function test_account_schema_has_the_required_owner_key_and_index(): void
    {
        $indexes = Schema::getIndexes('accounts');
        $compositeOwnerKeyExists = collect($indexes)->contains(
            fn (array $index): bool => $index['unique'] && $index['columns'] === ['id', 'user_id'],
        );

        $this->assertTrue($compositeOwnerKeyExists);
        $this->assertTrue(Schema::hasIndex('accounts', ['user_id', 'is_active']));
    }

    public function test_database_rejects_an_account_without_an_existing_user(): void
    {
        $this->expectException(QueryException::class);

        DB::table('accounts')->insert([
            'user_id' => 999999,
            'name' => 'Cont orfan',
            'account_type' => 'cash',
            'currency' => 'RON',
            'opening_balance' => '0.0000',
            'is_active' => true,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function validAccountInput(): array
    {
        return [
            'name' => 'Cont de test',
            'account_type' => AccountType::Cash->value,
            'currency' => 'RON',
            'opening_balance' => '0.00',
        ];
    }
}

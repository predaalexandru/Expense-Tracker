<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use App\Support\AccountBalanceCalculator;
use App\Support\DecimalAmountArithmetic;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountBalanceTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_account_without_financial_activity_shows_its_initial_balance_as_current_balance(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['opening_balance' => '125.50']);

        $this->actingAs($user)->get(route('accounts.index'))
            ->assertOk()->assertSee('Sold inițial')->assertSee('125.50')->assertSee('RON')->assertSee('Sold curent');
        $this->get(route('accounts.show', $account))
            ->assertOk()->assertSee('Sold inițial')->assertSee('125.50')->assertSee('RON')->assertSee('Sold curent');

        $this->assertSame('125.50', app(AccountBalanceCalculator::class)->calculateForAccount($user, $account));
    }

    public function test_negative_opening_balance_and_credit_card_debt_are_preserved(): void
    {
        $user = User::factory()->create();
        $card = Account::factory()->for($user)->create([
            'account_type' => AccountType::CreditCard,
            'currency' => 'KWD',
            'opening_balance' => '-123.456',
        ]);

        $this->actingAs($user)->get(route('accounts.show', $card))
            ->assertOk()->assertSee('-123.456 KWD')->assertSee('Soldul negativ reprezintă datoria cardului de credit.');
        $this->assertSame('-123.456', app(AccountBalanceCalculator::class)->calculateForAccount($user, $card));
    }

    public function test_zero_decimal_currency_keeps_integral_values_in_the_account_balance(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['currency' => 'JPY', 'opening_balance' => '1000']);
        $this->createTransaction($user, $account, TransactionType::Income, '120');
        $this->createTransaction($user, $account, TransactionType::Expense, '20');

        $this->assertSame('1100', app(AccountBalanceCalculator::class)->calculateForAccount($user, $account));
    }

    public function test_income_and_expense_update_the_balance_with_exact_decimal_arithmetic(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['opening_balance' => '100.00']);
        $this->createTransaction($user, $account, TransactionType::Income, '25.10');
        $this->createTransaction($user, $account, TransactionType::Expense, '5.25');

        $this->assertSame('119.85', app(AccountBalanceCalculator::class)->calculateForAccount($user, $account));
    }

    public function test_outgoing_incoming_same_currency_and_cross_currency_transfers_use_the_stored_account_amounts(): void
    {
        $user = User::factory()->create();
        $source = Account::factory()->for($user)->create(['currency' => 'RON', 'opening_balance' => '100.00']);
        $sameCurrencyDestination = Account::factory()->for($user)->create(['currency' => 'RON', 'opening_balance' => '5.00']);
        $foreignCurrencyDestination = Account::factory()->for($user)->create(['currency' => 'USD', 'opening_balance' => '1.00']);

        $this->createTransfer($user, $source, $sameCurrencyDestination, '20.00', '20.00', '1.0000000000');
        $this->createTransfer($user, $source, $foreignCurrencyDestination, '10.00', '2.50', '0.2500000000');

        $balances = app(AccountBalanceCalculator::class)->calculateForAccounts(
            $user,
            new Collection([$source, $sameCurrencyDestination, $foreignCurrencyDestination]),
        );

        $this->assertSame('70.00', $balances[$source->id]);
        $this->assertSame('25.00', $balances[$sameCurrencyDestination->id]);
        $this->assertSame('3.50', $balances[$foreignCurrencyDestination->id]);
        $this->assertSame('RON', $source->currency);
        $this->assertSame('USD', $foreignCurrencyDestination->currency);
    }

    public function test_paying_a_credit_card_by_transfer_reduces_debt_without_creating_income_or_expense(): void
    {
        $user = User::factory()->create();
        $bank = Account::factory()->for($user)->create(['currency' => 'EUR', 'opening_balance' => '1000.00']);
        $card = Account::factory()->for($user)->create([
            'account_type' => AccountType::CreditCard,
            'currency' => 'EUR',
            'opening_balance' => '-2500.00',
        ]);
        $transfer = $this->createTransfer($user, $bank, $card, '300.00', '300.00', '1.0000000000');

        $balances = app(AccountBalanceCalculator::class)->calculateForAccounts($user, new Collection([$bank, $card]));

        $this->assertSame('700.00', $balances[$bank->id]);
        $this->assertSame('-2200.00', $balances[$card->id]);
        $this->assertDatabaseHas('transfers', ['id' => $transfer->id]);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_transactions_and_transfers_edits_and_deletions_are_reflected_immediately(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['opening_balance' => '10.00']);
        $other = Account::factory()->for($user)->create(['opening_balance' => '0.00']);
        $transaction = $this->createTransaction($user, $account, TransactionType::Income, '20.00');
        $calculator = app(AccountBalanceCalculator::class);

        $this->assertSame('30.00', $calculator->calculateForAccount($user, $account));
        $transaction->update(['amount' => '25.00']);
        $this->assertSame('35.00', $calculator->calculateForAccount($user, $account));
        $transaction->delete();
        $this->assertSame('10.00', $calculator->calculateForAccount($user, $account));

        $transfer = $this->createTransfer($user, $other, $account, '4.00', '4.00', '1.0000000000');
        $this->assertSame('14.00', $calculator->calculateForAccount($user, $account));
        $transfer->update(['source_amount' => '6.00', 'destination_amount' => '7.50']);
        $this->assertSame('17.50', $calculator->calculateForAccount($user, $account));
        $this->assertSame('-6.00', $calculator->calculateForAccount($user, $other));
        $transfer->delete();
        $this->assertSame('10.00', $calculator->calculateForAccount($user, $account));
    }

    public function test_deactivated_accounts_keep_their_historical_balance(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['opening_balance' => '50.00']);
        $this->createTransaction($user, $account, TransactionType::Expense, '15.00');

        $this->actingAs($user)->patch(route('accounts.deactivate', $account))->assertRedirect();
        $this->get(route('accounts.show', $account))
            ->assertOk()->assertSee('Dezactivat')->assertSee('35.00 RON');
        $this->assertSame('35.00', app(AccountBalanceCalculator::class)->calculateForAccount($user, $account->fresh()));
    }

    public function test_account_name_and_type_edits_preserve_existing_balance_and_financial_history(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['opening_balance' => '100.00']);
        $otherAccount = Account::factory()->for($user)->create(['opening_balance' => '10.00']);
        $transaction = $this->createTransaction($user, $account, TransactionType::Income, '25.00');
        $transfer = $this->createTransfer($user, $otherAccount, $account, '5.00', '5.00', '1.0000000000');
        $balanceBefore = app(AccountBalanceCalculator::class)->calculateForAccount($user, $account);

        $this->actingAs($user)->put(route('accounts.update', $account), [
            'name' => 'Cont redenumit',
            'account_type' => AccountType::Savings->value,
            'currency' => $account->currency,
            'opening_balance' => '100.00',
        ])->assertRedirect(route('accounts.show', $account));

        $this->assertSame($balanceBefore, app(AccountBalanceCalculator::class)->calculateForAccount($user, $account->fresh()));
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'account_id' => $account->id,
            'amount' => '25.0000',
            'transaction_date' => '2026-01-15',
        ]);
        $this->assertDatabaseHas('transfers', [
            'id' => $transfer->id,
            'source_account_id' => $otherAccount->id,
            'destination_account_id' => $account->id,
            'destination_amount' => '5.0000',
        ]);
    }

    public function test_balances_are_scoped_to_the_authenticated_owner_and_foreign_accounts_are_rejected(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $account = Account::factory()->for($owner)->create(['opening_balance' => '10.00']);
        $otherAccount = Account::factory()->for($otherUser)->create(['opening_balance' => '500.00']);
        $this->createTransaction($otherUser, $otherAccount, TransactionType::Income, '200.00');

        $this->assertSame('10.00', app(AccountBalanceCalculator::class)->calculateForAccount($owner, $account));
        $this->actingAs($owner)->get(route('accounts.index'))->assertOk()->assertDontSee('700.0000');

        $this->expectException(\InvalidArgumentException::class);
        app(AccountBalanceCalculator::class)->calculateForAccount($owner, $otherAccount);
    }

    public function test_signed_decimal_arithmetic_handles_large_values_without_float_conversion(): void
    {
        $arithmetic = app(DecimalAmountArithmetic::class);

        $this->assertSame('1000000000000000.0000', $arithmetic->addSigned('999999999999999.9999', '0.0001'));
        $this->assertSame('-1000000000000000.0000', $arithmetic->subtractSigned('-999999999999999.9999', '0.0001'));
        $this->assertSame('0.0000', $arithmetic->addSigned('-123456789.1234', '123456789.1234'));
    }

    public function test_account_list_uses_a_fixed_number_of_financial_queries_as_account_count_grows(): void
    {
        $user = User::factory()->create();
        Account::factory()->for($user)->create();
        $singleAccountQueryCount = $this->countAccountListQueries($user);

        for ($accountNumber = 0; $accountNumber < 7; $accountNumber++) {
            Account::factory()->for($user)->create();
        }

        $manyAccountsQueryCount = $this->countAccountListQueries($user);

        $this->assertSame(3, $singleAccountQueryCount);
        $this->assertSame($singleAccountQueryCount, $manyAccountsQueryCount);
    }

    private function createTransaction(User $user, Account $account, TransactionType $type, string $amount): Transaction
    {
        return Transaction::factory()->for($user)->create([
            'account_id' => $account->id,
            'transaction_type' => $type,
            'amount' => $amount,
            'transaction_date' => '2026-01-15',
        ]);
    }

    private function createTransfer(User $user, Account $source, Account $destination, string $sourceAmount, string $destinationAmount, string $exchangeRate): Transfer
    {
        return Transfer::factory()->for($user)->create([
            'source_account_id' => $source->id,
            'destination_account_id' => $destination->id,
            'source_amount' => $sourceAmount,
            'destination_amount' => $destinationAmount,
            'exchange_rate' => $exchangeRate,
            'transfer_date' => '2026-01-15',
        ]);
    }

    private function countAccountListQueries(User $user): int
    {
        $count = 0;

        DB::listen(function (QueryExecuted $query) use (&$count): void {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'select')
                && (str_contains($query->sql, 'accounts')
                    || str_contains($query->sql, 'transactions')
                    || str_contains($query->sql, 'transfers'))) {
                $count++;
            }
        });

        $this->actingAs($user)->get(route('accounts.index'))->assertOk();

        return $count;
    }
}

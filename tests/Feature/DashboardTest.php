<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use App\Notifications\BudgetThresholdReached;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_dashboard_composes_financial_data_for_the_user_and_separates_currencies_and_transfers(): void
    {
        $this->travelTo('2026-11-15 22:30:00 UTC');
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest', 'default_currency' => 'RON']);
        $otherUser = User::factory()->create(['timezone' => 'Europe/Bucharest']);
        $ron = Account::factory()->for($user)->create(['name' => 'Cont RON', 'currency' => 'RON', 'opening_balance' => '1000.0000']);
        $eur = Account::factory()->for($user)->create(['name' => 'Cont EUR', 'currency' => 'EUR']);
        $creditCard = Account::factory()->for($user)->create([
            'name' => 'Card USD',
            'account_type' => AccountType::CreditCard,
            'currency' => 'USD',
            'is_active' => false,
        ]);
        $jpy = Account::factory()->for($user)->create(['name' => 'Cont JPY', 'currency' => 'JPY']);
        $usd = Account::factory()->for($user)->create(['name' => 'Cont USD', 'currency' => 'USD']);
        $otherAccount = Account::factory()->for($otherUser)->create(['currency' => 'RON']);
        $incomeCategory = Category::factory()->for($user)->create(['category_type' => CategoryType::Income, 'name' => 'Salariu']);
        $expenseCategory = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense, 'name' => 'Locuință']);
        $otherCategory = Category::factory()->for($otherUser)->create(['category_type' => CategoryType::Expense]);

        $this->createTransaction($user, $ron, $incomeCategory, TransactionType::Income, '123.45', '2026-11-05');
        $this->createTransaction($user, $ron, $expenseCategory, TransactionType::Expense, '80.00', '2026-11-10');
        $this->createTransaction($user, $ron, $incomeCategory, TransactionType::Income, '100.00', '2026-10-10');
        $this->createTransaction($user, $ron, $expenseCategory, TransactionType::Expense, '90.00', '2026-10-11');
        $this->createTransaction($user, $creditCard, $expenseCategory, TransactionType::Expense, '25.00', '2026-11-12');
        $this->createTransaction($user, $jpy, $incomeCategory, TransactionType::Income, '500', '2026-11-13');
        $this->createTransaction($user, $usd, $incomeCategory, TransactionType::Income, '999999999999.99', '2026-06-06');
        $this->createTransaction($user, $eur, $expenseCategory, TransactionType::Expense, '12.00', '2026-11-14');
        $this->createTransaction($user, $ron, $incomeCategory, TransactionType::Income, '200.00', '2026-06-05');
        foreach (range(1, 10) as $index) {
            $this->createTransaction($user, $ron, $expenseCategory, TransactionType::Expense, '1.00', '2026-07-01');
        }
        $this->createTransaction($otherUser, $otherAccount, $otherCategory, TransactionType::Expense, '999.99', '2026-11-10');
        $transfer = Transfer::factory()->for($user)->create([
            'source_account_id' => $ron->id,
            'destination_account_id' => $eur->id,
            'source_amount' => '20.00',
            'destination_amount' => '4.40',
            'exchange_rate' => '0.2200000000',
            'transfer_date' => '2026-11-14',
            'description' => 'Economii în EUR',
        ]);
        Budget::factory()->for($user)->create([
            'category_id' => $expenseCategory->id,
            'currency' => 'RON',
            'period_start' => '2026-11-01',
            'period_end' => '2026-11-30',
            'amount_limit' => '100.00',
        ]);
        $overBudgetCategory = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense, 'name' => 'Transport']);
        $this->createTransaction($user, $eur, $overBudgetCategory, TransactionType::Expense, '12.00', '2026-11-14');
        Budget::factory()->for($user)->create([
            'category_id' => $overBudgetCategory->id,
            'currency' => 'EUR',
            'period_start' => '2026-11-01',
            'period_end' => '2026-11-30',
            'amount_limit' => '10.00',
        ]);
        $user->notify(new BudgetThresholdReached(1, 'RON'));

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('2026-11-01');
        $response->assertSee('2026-11-16');
        $response->assertSee('123.45', false);
        $response->assertSee('80.00', false);
        $response->assertSee('500 JPY');
        $response->assertSee('Card USD');
        $response->assertSee('sold negativ reprezintă datorie');
        $response->assertSee('4.40 EUR');
        $response->assertSee('0.2200000000');
        $response->assertSee('Un buget a ajuns');
        $response->assertSee('Depășit');
        $response->assertSee('grid grid-cols-2 gap-2 sm:grid-cols-3 lg:mt-8 lg:flex lg:flex-col', false);
        $response->assertSee('role="img" aria-label="06/2026 RON: venituri 200.00, cheltuieli 0.00"', false);
        $response->assertSee('<span class="rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-700">1</span>', false);
        $response->assertDontSee('999.99 RON');

        $response->assertViewHas('summary', function (array $summary) use ($creditCard, $eur, $transfer, $usd): bool {
            $this->assertSame('123.45', $summary['currencies']['RON']['income']['current']);
            $this->assertSame('80.00', $summary['currencies']['RON']['expense']['current']);
            $this->assertSame('43.45', $summary['currencies']['RON']['net']['current']);
            $this->assertSame('23.45', $summary['currencies']['RON']['income']['difference']);
            $this->assertSame('23.5', $summary['currencies']['RON']['income']['percentage_change']);
            $this->assertSame('-10.00', $summary['currencies']['RON']['expense']['difference']);
            $this->assertSame('-11.1', $summary['currencies']['RON']['expense']['percentage_change']);
            $this->assertSame('-25.00', $summary['balances'][$creditCard->id]);
            $this->assertSame('-19.60', $summary['balances'][$eur->id]);
            $this->assertSame('1223.45', $summary['account_balances']['RON']);
            $this->assertSame('2026-06', $summary['evolution']['RON'][0]['month']);
            $this->assertSame('200.00', $summary['evolution']['RON'][0]['income']);
            $this->assertSame('500', $summary['currencies']['JPY']['income']['current']);
            $this->assertSame('999999999974.99', $summary['account_balances']['USD']);
            $this->assertSame('999999999999.99', $summary['balances'][$usd->id]);
            $this->assertSame('999999999999.99', $summary['evolution']['USD'][0]['income']);
            $this->assertCount(8, $summary['transactions']);
            $this->assertCount(1, $summary['transfers']);
            $this->assertCount(1, $summary['notifications']);
            $nearLimitBudget = collect($summary['budgets'])->firstWhere('currency', 'RON');
            $overLimitBudget = collect($summary['budgets'])->firstWhere('currency', 'EUR');
            $this->assertTrue($summary['budget_summaries'][$nearLimitBudget->id]['near_limit']);
            $this->assertSame('100.00', $summary['budget_summaries'][$nearLimitBudget->id]['limit']);
            $this->assertTrue($summary['budget_summaries'][$overLimitBudget->id]['is_over_budget']);
            $this->assertSame($transfer->id, $summary['transfers']->first()['id']);
            $this->assertSame('EUR', $summary['transfers']->first()['destination_currency']);

            return true;
        });
    }

    public function test_dashboard_handles_a_user_without_financial_records(): void
    {
        $this->travelTo('2026-11-15 22:30:00 UTC');
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest', 'default_currency' => 'RON']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Nu ai încă niciun cont');
        $response->assertSee('Nu ai bugete active');
        $response->assertSee('Nu există tranzacții încă');
        $response->assertSee('Nu există transferuri încă');
        $response->assertSee('Nu ai notificări încă');
        $response->assertViewHas('summary', function (array $summary): bool {
            return $summary['currencies']['RON']['income']['current'] === '0.00'
                && $summary['currencies']['RON']['income']['percentage_change'] === null
                && count($summary['evolution']['RON']) === 6
                && $summary['accounts']->isEmpty()
                && $summary['budgets']->isEmpty();
        });
    }

    public function test_dashboard_query_count_does_not_grow_with_the_number_of_accounts(): void
    {
        $this->travelTo('2026-11-15 12:00:00 UTC');
        $user = User::factory()->create();
        $source = Account::factory()->for($user)->create();
        $destination = Account::factory()->for($user)->create();
        $category = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $this->createTransaction($user, $source, $category, TransactionType::Expense, '5.00', '2026-11-10');
        foreach (range(1, 500) as $index) {
            $this->createTransaction($user, $source, $category, TransactionType::Expense, '1.00', '2026-11-10');
        }
        Transfer::factory()->for($user)->create([
            'source_account_id' => $source->id,
            'destination_account_id' => $destination->id,
            'transfer_date' => '2026-11-11',
        ]);
        Budget::factory()->for($user)->create([
            'category_id' => $category->id,
            'currency' => 'RON',
            'period_start' => '2026-11-01',
            'period_end' => '2026-11-30',
        ]);

        $singleAccountQueryCount = $this->countDashboardQueries($user);

        Account::factory()->count(10)->for($user)->create();

        $manyAccountsQueryCount = $this->countDashboardQueries($user);

        $this->assertSame([21, 2], $singleAccountQueryCount);
        $this->assertSame($singleAccountQueryCount, $manyAccountsQueryCount);
    }

    private function createTransaction(
        User $user,
        Account $account,
        Category $category,
        TransactionType $type,
        string $amount,
        string $date,
    ): Transaction {
        return Transaction::factory()->for($user)->create([
            'account_id' => $account->id,
            'category_id' => $category->id,
            'transaction_type' => $type,
            'amount' => $amount,
            'transaction_date' => $date,
        ]);
    }

    /** @return array{int, int} */
    private function countDashboardQueries(User $user): array
    {
        $count = 0;
        $notificationQueryCount = 0;

        DB::listen(function (QueryExecuted $query) use (&$count, &$notificationQueryCount): void {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
                $count++;

                if (str_contains(strtolower($query->sql), 'notifications')) {
                    $notificationQueryCount++;
                }
            }
        });

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        return [$count, $notificationQueryCount];
    }
}

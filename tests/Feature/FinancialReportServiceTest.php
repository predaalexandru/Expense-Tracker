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
use App\Support\FinancialPeriod;
use App\Support\FinancialReportService;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinancialReportServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_totals_are_exact_and_grouped_by_currency_and_transaction_type(): void
    {
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest']);
        $expenseCategory = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $incomeCategory = Category::factory()->for($user)->create(['category_type' => CategoryType::Income]);
        $ronAccount = Account::factory()->for($user)->create(['currency' => 'RON']);
        $eurAccount = Account::factory()->for($user)->create(['currency' => 'EUR']);
        $usdAccount = Account::factory()->for($user)->create(['currency' => 'USD']);
        $jpyAccount = Account::factory()->for($user)->create(['currency' => 'JPY']);
        $this->createTransaction($user, $ronAccount, $incomeCategory, TransactionType::Income, '123456789012.34');
        $this->createTransaction($user, $ronAccount, $incomeCategory, TransactionType::Income, '0.66');
        $this->createTransaction($user, $ronAccount, $expenseCategory, TransactionType::Expense, '10.25');
        $this->createTransaction($user, $eurAccount, $incomeCategory, TransactionType::Income, '5.25');
        $this->createTransaction($user, $eurAccount, $expenseCategory, TransactionType::Expense, '1.00');
        $this->createTransaction($user, $usdAccount, $incomeCategory, TransactionType::Income, '9.10');
        $this->createTransaction($user, $jpyAccount, $expenseCategory, TransactionType::Expense, '12');

        $report = app(FinancialReportService::class)->report(
            $user,
            FinancialPeriod::fromDates($user, '2026-01-01', '2026-01-31'),
        );

        $this->assertSame([
            'EUR' => ['income' => '5.2500', 'expense' => '1.0000', 'net' => '4.2500'],
            'JPY' => ['income' => '0.0000', 'expense' => '12.0000', 'net' => '-12.0000'],
            'RON' => ['income' => '123456789013.0000', 'expense' => '10.2500', 'net' => '123456789002.7500'],
            'USD' => ['income' => '9.1000', 'expense' => '0.0000', 'net' => '9.1000'],
        ], $report['totals']);
        $this->assertSame('123456789013.0000', $report['monthly']['2026-01']['RON']['income']);
    }

    public function test_categories_are_grouped_by_exact_category_without_parent_rollups(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['currency' => 'RON']);
        $parent = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense, 'name' => 'Casa']);
        $child = Category::factory()->for($user)->create([
            'category_type' => CategoryType::Expense,
            'parent_id' => $parent->id,
            'name' => 'Utilitati',
        ]);
        $this->createTransaction($user, $account, $parent, TransactionType::Expense, '20.00');
        $this->createTransaction($user, $account, $child, TransactionType::Expense, '40.00');

        $report = app(FinancialReportService::class)->report($user, FinancialPeriod::fromDates($user, '2026-01-01', '2026-01-31'));

        $this->assertSame('20.0000', $report['categories']['RON']['expense'][(string) $parent->id]['amount']);
        $this->assertSame('40.0000', $report['categories']['RON']['expense'][(string) $child->id]['amount']);
        $this->assertSame('60.0000', $report['totals']['RON']['expense']);
    }

    public function test_transfers_are_reported_separately_in_each_accounts_currency(): void
    {
        $user = User::factory()->create();
        $ronAccount = Account::factory()->for($user)->create(['currency' => 'RON']);
        $eurAccount = Account::factory()->for($user)->create(['currency' => 'EUR']);
        $category = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $this->createTransaction($user, $ronAccount, $category, TransactionType::Expense, '3.00');
        Transfer::factory()->for($user)->create([
            'source_account_id' => $ronAccount->id,
            'destination_account_id' => $eurAccount->id,
            'source_amount' => '100.00',
            'destination_amount' => '20.00',
            'exchange_rate' => '0.2000000000',
            'transfer_date' => '2026-01-15',
        ]);

        $report = app(FinancialReportService::class)->report($user, FinancialPeriod::fromDates($user, '2026-01-01', '2026-01-31'));

        $this->assertSame('3.0000', $report['totals']['RON']['expense']);
        $this->assertSame(['outgoing' => '100.0000', 'incoming' => '0.0000'], $report['transfers']['RON']);
        $this->assertSame(['outgoing' => '0.0000', 'incoming' => '20.0000'], $report['transfers']['EUR']);
        $this->assertArrayNotHasKey('EUR', $report['totals']);
    }

    public function test_period_account_category_and_type_filters_are_owner_scoped(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $ronAccount = Account::factory()->for($user)->create(['currency' => 'RON']);
        $eurAccount = Account::factory()->for($user)->create(['currency' => 'EUR']);
        $otherAccount = Account::factory()->for($otherUser)->create(['currency' => 'RON']);
        $expense = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $otherExpense = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $income = Category::factory()->for($user)->create(['category_type' => CategoryType::Income]);
        $this->createTransaction($user, $ronAccount, $expense, TransactionType::Expense, '10.00', '2026-01-10');
        $this->createTransaction($user, $ronAccount, $otherExpense, TransactionType::Expense, '20.00', '2026-01-10');
        $this->createTransaction($user, $eurAccount, $income, TransactionType::Income, '30.00', '2026-01-10');
        $this->createTransaction($user, $ronAccount, $expense, TransactionType::Expense, '40.00', '2026-02-10');
        $this->createTransaction($otherUser, $otherAccount, Category::factory()->for($otherUser)->create(['category_type' => CategoryType::Expense]), TransactionType::Expense, '50.00', '2026-01-10');

        $report = app(FinancialReportService::class)->report(
            $user,
            FinancialPeriod::fromDates($user, '2026-01-01', '2026-01-31'),
            ['account_id' => $ronAccount->id, 'category_id' => $expense->id, 'transaction_type' => TransactionType::Expense],
        );

        $this->assertSame(['RON' => ['income' => '0.0000', 'expense' => '10.0000', 'net' => '-10.0000']], $report['totals']);
        $this->assertSame(['2026-01'], array_keys($report['monthly']));
    }

    public function test_comparison_returns_exact_difference_and_null_percentage_for_zero_reference(): void
    {
        $this->travelTo('2026-03-15 12:00:00 UTC');
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest']);
        $account = Account::factory()->for($user)->create(['currency' => 'RON']);
        $income = Category::factory()->for($user)->create(['category_type' => CategoryType::Income]);
        $expense = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $this->createTransaction($user, $account, $income, TransactionType::Income, '100.00', '2026-02-10');
        $this->createTransaction($user, $account, $income, TransactionType::Income, '125.00', '2026-03-10');
        $this->createTransaction($user, $account, $expense, TransactionType::Expense, '25.00', '2026-03-11');

        $comparison = app(FinancialReportService::class)->comparePeriods($user, FinancialPeriod::currentMonthToDate($user));

        $this->assertSame(['start_date' => '2026-03-01', 'end_date' => '2026-03-15'], $comparison['current_period']);
        $this->assertSame(['start_date' => '2026-02-01', 'end_date' => '2026-02-15'], $comparison['previous_period']);
        $this->assertSame('25.0000', $comparison['transactions']['RON']['income']['difference']);
        $this->assertSame('25.0', $comparison['transactions']['RON']['income']['percentage_change']);
        $this->assertSame('25.0000', $comparison['transactions']['RON']['expense']['difference']);
        $this->assertNull($comparison['transactions']['RON']['expense']['percentage_change']);
    }

    public function test_report_queries_do_not_grow_with_the_number_of_accounts_or_categories(): void
    {
        $user = User::factory()->create();
        $expense = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);

        for ($index = 0; $index < 12; $index++) {
            $account = Account::factory()->for($user)->create(['currency' => $index % 2 === 0 ? 'RON' : 'EUR']);
            $category = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
            $this->createTransaction($user, $account, $index % 2 === 0 ? $expense : $category, TransactionType::Expense, '1.00');
        }

        $service = app(FinancialReportService::class);
        $period = FinancialPeriod::fromDates($user, '2026-01-01', '2026-01-31');
        $firstQueryCount = 0;
        DB::listen(function (QueryExecuted $query) use (&$firstQueryCount): void {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'select')
                && (str_contains($query->sql, 'transactions') || str_contains($query->sql, 'transfers'))) {
                $firstQueryCount++;
            }
        });

        $service->report($user, $period);
        $this->assertSame(2, $firstQueryCount);

        $budgets = [];

        foreach (range(1, 12) as $index) {
            $category = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
            $budgets[] = Budget::factory()->for($user)->create([
                'category_id' => $category->id,
                'currency' => 'RON',
                'period_start' => '2026-01-01',
                'period_end' => '2026-01-31',
            ]);
        }

        $budgetQueryCount = 0;
        DB::listen(function (QueryExecuted $query) use (&$budgetQueryCount): void {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'select') && str_contains($query->sql, 'transactions')) {
                $budgetQueryCount++;
            }
        });

        app(BudgetSpendingCalculator::class)->summarizeMany($budgets);
        $this->assertSame(1, $budgetQueryCount);
    }

    private function createTransaction(
        User $user,
        Account $account,
        Category $category,
        TransactionType $type,
        string $amount,
        string $date = '2026-01-15',
    ): Transaction {
        return Transaction::factory()->for($user)->create([
            'account_id' => $account->id,
            'category_id' => $category->id,
            'transaction_type' => $type,
            'amount' => $amount,
            'transaction_date' => $date,
        ]);
    }
}

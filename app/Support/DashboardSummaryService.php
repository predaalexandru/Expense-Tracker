<?php

namespace App\Support;

use App\Models\Account;
use App\Models\Budget;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardSummaryService
{
    public function __construct(
        private readonly AccountBalanceCalculator $balanceCalculator,
        private readonly BudgetSpendingCalculator $budgetCalculator,
        private readonly DecimalAmountArithmetic $arithmetic,
        private readonly FinancialReportService $reportService,
    ) {}

    /**
     * @return array{
     *     period: array{start_date: string, end_date: string},
     *     currencies: array<string, array<string, array{current: string, previous: string, difference: string, percentage_change: ?string}>>,
     *     account_balances: array<string, string>,
     *     accounts: Collection<int, Account>,
     *     balances: array<int, string>,
     *     opening_balances: array<int, string>,
     *     evolution: array<string, array<int, array{month: string, label: string, income: string, expense: string, income_width: string, expense_width: string}>>,
     *     budgets: Collection<int, Budget>,
     *     budget_summaries: array<int, array{limit: string, spent: string, remaining: string, percentage: string, progress_width: string, is_over_budget: bool, near_limit: bool}>,
     *     transactions: Collection<int, array{id: int, date: string, type: string, type_label: string, amount: string, currency: string, account: string, category: string, description: ?string}>,
     *     transfers: Collection<int, array{id: int, date: string, source_amount: string, source_currency: string, destination_amount: string, destination_currency: string, source_account: string, destination_account: string, exchange_rate: string, description: ?string}>,
     *     notifications: Collection<int, array{id: string, message: string, created_at: Carbon|null, is_read: bool}>
     * }
     */
    public function summarize(User $user): array
    {
        $currentPeriod = FinancialPeriod::currentMonthToDate($user);
        $comparison = $this->reportService->comparePeriods($user, $currentPeriod, includeTransfers: false);
        $today = CarbonImmutable::parse($currentPeriod->endDate, $user->timezone);
        $historyStart = $today->startOfMonth()->subMonthsNoOverflow(5)->toDateString();
        $historyPeriod = FinancialPeriod::fromDates($user, $historyStart, $currentPeriod->endDate);
        $history = $this->reportService->report($user, $historyPeriod, includeTransfers: false);

        $accounts = $user->accounts()
            ->select(['id', 'user_id', 'name', 'account_type', 'currency', 'opening_balance', 'is_active'])
            ->orderBy('name')
            ->orderBy('id')
            ->get();
        $balances = $this->balanceCalculator->calculateForAccounts($user, $accounts);
        $openingBalances = [];
        $accountBalances = [];

        foreach ($accounts as $account) {
            $openingBalances[$account->id] = $this->balanceCalculator->formatAmountForAccount($account, (string) $account->opening_balance);
            $accountBalances[$account->currency] ??= '0.0000';
            $accountBalances[$account->currency] = $this->arithmetic->addSigned($accountBalances[$account->currency], $balances[$account->id]);
        }

        $currencies = array_unique([
            $user->default_currency,
            ...$accounts->pluck('currency')->all(),
            ...array_keys($comparison['transactions']),
            ...array_keys($history['totals']),
        ]);
        sort($currencies);
        $monthlySummaries = [];

        foreach ($currencies as $currency) {
            foreach (['income', 'expense', 'net'] as $metric) {
                $metricComparison = $comparison['transactions'][$currency][$metric] ?? [
                    'current' => '0.0000',
                    'previous' => '0.0000',
                    'difference' => '0.0000',
                    'percentage_change' => null,
                ];
                $monthlySummaries[$currency][$metric] = [
                    'current' => $this->formatCurrency($currency, $metricComparison['current']),
                    'previous' => $this->formatCurrency($currency, $metricComparison['previous']),
                    'difference' => $this->formatCurrency($currency, $metricComparison['difference']),
                    'percentage_change' => $metricComparison['percentage_change'],
                ];
            }
        }

        $evolution = $this->formatEvolution($history['monthly'], $currencies, $today);
        $budgets = $user->budgets()
            ->with(['category:id,name,color,icon'])
            ->whereDate('period_start', '<=', $currentPeriod->endDate)
            ->whereDate('period_end', '>=', $currentPeriod->startDate)
            ->orderBy('period_start')
            ->orderBy('category_id')
            ->get(['id', 'user_id', 'category_id', 'currency', 'period_start', 'period_end', 'amount_limit']);
        $budgetSummaries = $this->budgetCalculator->summarizeMany($budgets);

        foreach ($budgets as $budget) {
            $summary = $budgetSummaries[$budget->id];
            $budgetSummaries[$budget->id] = [
                'limit' => $this->formatCurrency($budget->currency, (string) $budget->amount_limit),
                'spent' => $this->formatCurrency($budget->currency, $summary['spent']),
                'remaining' => $this->formatCurrency($budget->currency, $summary['remaining']),
                'percentage' => $summary['percentage'],
                'progress_width' => $summary['is_over_budget'] ? '100.0' : $summary['percentage'],
                'is_over_budget' => $summary['is_over_budget'],
                'near_limit' => $summary['is_over_budget'] || $this->arithmetic->isAtLeastPercentage($summary['spent'], (string) $budget->amount_limit, 80),
            ];
        }

        $transactions = $user->transactions()
            ->with(['account:id,user_id,name,currency', 'category:id,user_id,name'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(8)
            ->get(['id', 'user_id', 'account_id', 'category_id', 'transaction_type', 'amount', 'transaction_date', 'description'])
            ->map(fn ($transaction): array => [
                'id' => $transaction->id,
                'date' => $transaction->transaction_date->format('d.m.Y'),
                'type' => $transaction->transaction_type->value,
                'type_label' => $transaction->transaction_type->label(),
                'amount' => $this->formatCurrency($transaction->account->currency, (string) $transaction->amount),
                'currency' => $transaction->account->currency,
                'account' => $transaction->account->name,
                'category' => $transaction->category?->name ?? 'Fără categorie',
                'description' => $transaction->description,
            ]);
        $transfers = $user->transfers()
            ->with(['sourceAccount:id,user_id,name,currency', 'destinationAccount:id,user_id,name,currency'])
            ->orderByDesc('transfer_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'user_id', 'source_account_id', 'destination_account_id', 'source_amount', 'destination_amount', 'exchange_rate', 'transfer_date', 'description'])
            ->map(fn ($transfer): array => [
                'id' => $transfer->id,
                'date' => $transfer->transfer_date->format('d.m.Y'),
                'source_amount' => $this->formatCurrency($transfer->sourceAccount->currency, (string) $transfer->source_amount),
                'source_currency' => $transfer->sourceAccount->currency,
                'destination_amount' => $this->formatCurrency($transfer->destinationAccount->currency, (string) $transfer->destination_amount),
                'destination_currency' => $transfer->destinationAccount->currency,
                'source_account' => $transfer->sourceAccount->name,
                'destination_account' => $transfer->destinationAccount->name,
                'exchange_rate' => (string) $transfer->exchange_rate,
                'description' => $transfer->description,
            ]);
        $notifications = $user->notifications()
            ->latest('created_at')
            ->limit(5)
            ->get(['id', 'type', 'data', 'read_at', 'created_at'])
            ->map(fn ($notification): array => [
                'id' => $notification->id,
                'message' => $this->notificationMessage($notification->data),
                'created_at' => $notification->created_at,
                'is_read' => $notification->read_at !== null,
            ]);

        foreach ($accountBalances as $currency => $balance) {
            $accountBalances[$currency] = $this->formatCurrency($currency, $balance);
        }

        return [
            'period' => ['start_date' => $currentPeriod->startDate, 'end_date' => $currentPeriod->endDate],
            'currencies' => $monthlySummaries,
            'account_balances' => $accountBalances,
            'accounts' => $accounts,
            'balances' => $balances,
            'opening_balances' => $openingBalances,
            'evolution' => $evolution,
            'budgets' => $budgets,
            'budget_summaries' => $budgetSummaries,
            'transactions' => $transactions,
            'transfers' => $transfers,
            'notifications' => $notifications,
        ];
    }

    /**
     * @param  array<string, array<string, array{income: string, expense: string}>>  $monthly
     * @param  array<int, string>  $currencies
     * @return array<string, array<int, array{month: string, label: string, income: string, expense: string, income_width: string, expense_width: string}>>
     */
    private function formatEvolution(array $monthly, array $currencies, CarbonImmutable $today): array
    {
        $months = [];
        $firstMonth = $today->startOfMonth()->subMonthsNoOverflow(5);

        for ($offset = 0; $offset < 6; $offset++) {
            $month = $firstMonth->addMonthsNoOverflow($offset);
            $months[] = ['key' => $month->format('Y-m'), 'label' => $month->format('m/Y')];
        }

        $evolution = [];

        foreach ($currencies as $currency) {
            $maximum = '0.0000';

            foreach ($months as $month) {
                $values = $monthly[$month['key']][$currency] ?? [];

                foreach (['income', 'expense'] as $type) {
                    $value = $values[$type] ?? '0.0000';

                    if ($this->arithmetic->compare($value, $maximum) > 0) {
                        $maximum = $value;
                    }
                }
            }

            foreach ($months as $month) {
                $values = $monthly[$month['key']][$currency] ?? [];
                $income = $values['income'] ?? '0.0000';
                $expense = $values['expense'] ?? '0.0000';
                $evolution[$currency][] = [
                    'month' => $month['key'],
                    'label' => $month['label'],
                    'income' => $this->formatCurrency($currency, $income),
                    'expense' => $this->formatCurrency($currency, $expense),
                    'income_width' => $maximum === '0.0000' ? '0.0' : $this->arithmetic->percentageUsed($income, $maximum),
                    'expense_width' => $maximum === '0.0000' ? '0.0' : $this->arithmetic->percentageUsed($expense, $maximum),
                ];
            }
        }

        return $evolution;
    }

    private function formatCurrency(string $currency, string $amount): string
    {
        $precision = CurrencyRegistry::precisionFor($currency);

        if ($precision === null) {
            throw new \InvalidArgumentException('Cannot format a dashboard amount for an unsupported currency.');
        }

        return $this->arithmetic->formatAtPrecision($amount, $precision);
    }

    /** @param array<string, mixed> $data */
    private function notificationMessage(array $data): string
    {
        $currency = (string) ($data['currency'] ?? '');

        return match ($data['event'] ?? '') {
            'budget_threshold_80' => 'Un buget a ajuns la cel puțin 80% din limită ('.$currency.').',
            'budget_exceeded_100' => 'Un buget a fost depășit ('.$currency.').',
            'recurring_transactions_generated' => ($data['count'] ?? 0).' tranzacții recurente au fost generate.',
            default => 'Ai primit o notificare nouă.',
        };
    }
}

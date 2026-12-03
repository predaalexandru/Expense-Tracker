<?php

namespace App\Support;

use App\Enums\TransactionType;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class FinancialReportService
{
    private const int ROW_BATCH_SIZE = 500;

    public function __construct(private readonly DecimalAmountArithmetic $arithmetic) {}

    /**
     * @param  array{account_id?: int|string|null, category_id?: int|string|null, transaction_type?: TransactionType|string|null, currency?: string|null}  $filters
     * @return array{
     *     period: array{start_date: string, end_date: string, timezone: string},
     *     totals: array<string, array{income: string, expense: string, net: string}>,
     *     categories: array<string, array<string, array<string, array{category_id: int|null, name: string, amount: string, share_percentage: ?string}>>>,
     *     monthly: array<string, array<string, array{income: string, expense: string}>>,
     *     transfers: array<string, array{outgoing: string, incoming: string}>
     * }
     */
    public function report(User $user, FinancialPeriod $period, array $filters = [], bool $includeTransfers = true): array
    {
        $totals = [];
        $categories = [];
        $monthly = [];

        $this->transactionQuery($user, $period, $filters)
            ->leftJoin('categories', function (JoinClause $join): void {
                $join->on('transactions.category_id', '=', 'categories.id')
                    ->on('transactions.user_id', '=', 'categories.user_id');
            })
            ->select('transactions.id', 'transactions.transaction_type', 'transactions.category_id', 'transactions.transaction_date', 'accounts.currency', 'categories.name as category_name')
            ->selectRaw('CAST(transactions.amount AS CHAR) AS amount_decimal')
            ->orderBy('transactions.id')
            ->chunkById(self::ROW_BATCH_SIZE, function ($transactions) use (&$totals, &$categories, &$monthly): void {
                foreach ($transactions as $transaction) {
                    $currency = (string) $transaction->currency;
                    $type = (string) $transaction->transaction_type;
                    $amount = (string) $transaction->amount_decimal;
                    $this->addAmount($totals, $currency, $type, $amount);

                    $month = substr((string) $transaction->transaction_date, 0, 7);
                    $monthly[$month] ??= [];
                    $this->addAmount($monthly[$month], $currency, $type, $amount);

                    $categoryKey = $transaction->category_id === null
                        ? 'uncategorized'
                        : (string) $transaction->category_id;
                    $categories[$currency][$type][$categoryKey] ??= [
                        'category_id' => $transaction->category_id === null ? null : (int) $transaction->category_id,
                        'name' => $transaction->category_name ?? 'Uncategorized',
                        'amount' => '0.0000',
                    ];
                    $categories[$currency][$type][$categoryKey]['amount'] = $this->arithmetic->add(
                        $categories[$currency][$type][$categoryKey]['amount'],
                        $amount,
                    );
                }
            }, 'transactions.id', 'id');

        $this->finalizeTotals($totals);
        ksort($totals);
        ksort($monthly);

        foreach ($monthly as &$monthlyCurrencies) {
            ksort($monthlyCurrencies);

            foreach ($monthlyCurrencies as &$amounts) {
                $amounts = [
                    'income' => $amounts['income'] ?? '0.0000',
                    'expense' => $amounts['expense'] ?? '0.0000',
                ];
            }
            unset($amounts);
        }
        unset($monthlyCurrencies);

        ksort($categories);

        foreach ($categories as $currency => &$types) {
            foreach ($types as $type => &$categoryGroups) {
                $groupTotal = $totals[$currency][$type] ?? '0.0000';

                foreach ($categoryGroups as &$category) {
                    $category['share_percentage'] = $this->arithmetic->compare($groupTotal, '0.0000') > 0
                        ? $this->arithmetic->percentageUsed($category['amount'], $groupTotal)
                        : null;
                }
                unset($category);

                uasort($categoryGroups, fn (array $left, array $right): int => $this->arithmetic->compare($right['amount'], $left['amount']));
            }
            unset($categoryGroups);
        }
        unset($types);

        return [
            'period' => [
                'start_date' => $period->startDate,
                'end_date' => $period->endDate,
                'timezone' => $period->timezone,
            ],
            'totals' => $totals,
            'categories' => $categories,
            'monthly' => $monthly,
            'transfers' => $includeTransfers ? $this->transferTotals($user, $period, $filters) : [],
        ];
    }

    /**
     * @param  array{account_id?: int|string|null, category_id?: int|string|null, transaction_type?: TransactionType|string|null, currency?: string|null}  $filters
     * @return array{
     *     current_period: array{start_date: string, end_date: string},
     *     previous_period: array{start_date: string, end_date: string},
     *     transactions: array<string, array<string, array{current: string, previous: string, difference: string, percentage_change: ?string}>>,
     *     transfers: array<string, array<string, array{current: string, previous: string, difference: string, percentage_change: ?string}>>
     * }
     */
    public function comparePeriods(
        User $user,
        FinancialPeriod $period,
        array $filters = [],
        bool $includeTransfers = true,
        ?array $currentReport = null,
    ): array {
        $previousPeriod = $period->previousComparable();
        $currentTransactions = $currentReport['totals'] ?? $this->transactionTotals($user, $period, $filters);
        $previousTransactions = $this->transactionTotals($user, $previousPeriod, $filters);
        $transferComparison = [];

        if ($includeTransfers) {
            $currentTransfers = $currentReport['transfers'] ?? $this->transferTotals($user, $period, $filters);
            $previousTransfers = $this->transferTotals($user, $previousPeriod, $filters);
            $transferComparison = $this->compareGroups($currentTransfers, $previousTransfers);
        }

        return [
            'current_period' => ['start_date' => $period->startDate, 'end_date' => $period->endDate],
            'previous_period' => ['start_date' => $previousPeriod->startDate, 'end_date' => $previousPeriod->endDate],
            'transactions' => $this->compareGroups($currentTransactions, $previousTransactions),
            'transfers' => $transferComparison,
        ];
    }

    /**
     * @param  array{account_id?: int|string|null, category_id?: int|string|null, transaction_type?: TransactionType|string|null, currency?: string|null}  $filters
     * @return array<string, array{outgoing: string, incoming: string}>
     */
    public function transferTotals(User $user, FinancialPeriod $period, array $filters = []): array
    {
        $period->assertTimezone($user);
        $totals = [];

        $this->transferQuery($user, $period, $filters)
            ->select('transfers.id', 'source_accounts.currency as source_currency', 'destination_accounts.currency as destination_currency')
            ->selectRaw('CAST(transfers.source_amount AS CHAR) AS source_amount_decimal')
            ->selectRaw('CAST(transfers.destination_amount AS CHAR) AS destination_amount_decimal')
            ->orderBy('transfers.id')
            ->chunkById(self::ROW_BATCH_SIZE, function ($transfers) use (&$totals): void {
                foreach ($transfers as $transfer) {
                    $this->addAmount($totals, (string) $transfer->source_currency, 'outgoing', (string) $transfer->source_amount_decimal);
                    $this->addAmount($totals, (string) $transfer->destination_currency, 'incoming', (string) $transfer->destination_amount_decimal);
                }
            }, 'transfers.id', 'id');

        foreach ($totals as $currency => $amounts) {
            $totals[$currency] = [
                'outgoing' => $amounts['outgoing'] ?? '0.0000',
                'incoming' => $amounts['incoming'] ?? '0.0000',
            ];
        }

        ksort($totals);

        return $totals;
    }

    /**
     * @param  array{account_id?: int|string|null, category_id?: int|string|null, transaction_type?: TransactionType|string|null, currency?: string|null}  $filters
     * @return LengthAwarePaginator<int, object>
     */
    public function transferDetails(User $user, FinancialPeriod $period, array $filters = []): LengthAwarePaginator
    {
        return $this->transferQuery($user, $period, $filters)
            ->select(
                'transfers.id',
                'transfers.transfer_date',
                'transfers.description',
                'source_accounts.name as source_account_name',
                'source_accounts.currency as source_currency',
                'destination_accounts.name as destination_account_name',
                'destination_accounts.currency as destination_currency',
            )
            ->selectRaw('CAST(transfers.source_amount AS CHAR) AS source_amount_decimal')
            ->selectRaw('CAST(transfers.destination_amount AS CHAR) AS destination_amount_decimal')
            ->selectRaw('CAST(transfers.exchange_rate AS CHAR) AS exchange_rate_decimal')
            ->orderByDesc('transfers.transfer_date')
            ->orderByDesc('transfers.id')
            ->paginate(20)
            ->withQueryString();
    }

    /**
     * @param  array{account_id?: int|string|null, category_id?: int|string|null, transaction_type?: TransactionType|string|null, currency?: string|null}  $filters
     */
    public function writeCsv(User $user, FinancialPeriod $period, array $filters, mixed $stream): void
    {
        if (! is_resource($stream)) {
            throw new \InvalidArgumentException('The CSV output must be a writable stream.');
        }

        fputcsv($stream, [
            'record_type', 'record_id', 'date', 'transaction_type', 'amount', 'currency', 'account', 'category',
            'source_account', 'destination_account', 'source_amount', 'source_currency', 'destination_amount',
            'destination_currency', 'exchange_rate', 'description', 'notes',
        ], ',', '"', '', "\r\n");

        $this->transactionQuery($user, $period, $filters)
            ->leftJoin('categories', function (JoinClause $join): void {
                $join->on('transactions.category_id', '=', 'categories.id')
                    ->on('transactions.user_id', '=', 'categories.user_id');
            })
            ->select(
                'transactions.id',
                'transactions.transaction_date',
                'transactions.transaction_type',
                'transactions.description',
                'transactions.notes',
                'accounts.name as account_name',
                'accounts.currency',
                'categories.name as category_name',
            )
            ->selectRaw('CAST(transactions.amount AS CHAR) AS amount_decimal')
            ->orderBy('transactions.id')
            ->chunkById(self::ROW_BATCH_SIZE, function ($transactions) use ($stream): void {
                foreach ($transactions as $transaction) {
                    fputcsv($stream, [
                        'transaction',
                        (string) $transaction->id,
                        (string) $transaction->transaction_date,
                        (string) $transaction->transaction_type,
                        $this->formatCsvAmount((string) $transaction->currency, (string) $transaction->amount_decimal),
                        (string) $transaction->currency,
                        $this->safeCsvText((string) $transaction->account_name),
                        $this->safeCsvText((string) ($transaction->category_name ?? '')),
                        '', '', '', '', '', '', '',
                        $this->safeCsvText((string) ($transaction->description ?? '')),
                        $this->safeCsvText((string) ($transaction->notes ?? '')),
                    ], ',', '"', '', "\r\n");
                }
            }, 'transactions.id', 'id');

        $this->transferQuery($user, $period, $filters)
            ->select(
                'transfers.id',
                'transfers.transfer_date',
                'transfers.description',
                'transfers.notes',
                'source_accounts.name as source_account_name',
                'source_accounts.currency as source_currency',
                'destination_accounts.name as destination_account_name',
                'destination_accounts.currency as destination_currency',
            )
            ->selectRaw('CAST(transfers.source_amount AS CHAR) AS source_amount_decimal')
            ->selectRaw('CAST(transfers.destination_amount AS CHAR) AS destination_amount_decimal')
            ->selectRaw('CAST(transfers.exchange_rate AS CHAR) AS exchange_rate_decimal')
            ->orderBy('transfers.id')
            ->chunkById(self::ROW_BATCH_SIZE, function ($transfers) use ($stream): void {
                foreach ($transfers as $transfer) {
                    fputcsv($stream, [
                        'transfer',
                        (string) $transfer->id,
                        (string) $transfer->transfer_date,
                        '', '', '', '', '',
                        $this->safeCsvText((string) $transfer->source_account_name),
                        $this->safeCsvText((string) $transfer->destination_account_name),
                        $this->formatCsvAmount((string) $transfer->source_currency, (string) $transfer->source_amount_decimal),
                        (string) $transfer->source_currency,
                        $this->formatCsvAmount((string) $transfer->destination_currency, (string) $transfer->destination_amount_decimal),
                        (string) $transfer->destination_currency,
                        (string) $transfer->exchange_rate_decimal,
                        $this->safeCsvText((string) ($transfer->description ?? '')),
                        $this->safeCsvText((string) ($transfer->notes ?? '')),
                    ], ',', '"', '', "\r\n");
                }
            }, 'transfers.id', 'id');
    }

    /**
     * @param  array{account_id?: int|string|null, category_id?: int|string|null, transaction_type?: TransactionType|string|null, currency?: string|null}  $filters
     */
    private function transactionQuery(User $user, FinancialPeriod $period, array $filters): Builder
    {
        $period->assertTimezone($user);
        $query = DB::table('transactions')
            ->join('accounts', function (JoinClause $join): void {
                $join->on('transactions.account_id', '=', 'accounts.id')
                    ->on('transactions.user_id', '=', 'accounts.user_id');
            })
            ->where('transactions.user_id', $user->id)
            ->whereBetween('transactions.transaction_date', [$period->startDate, $period->endDate]);

        if (($filters['account_id'] ?? null) !== null && $filters['account_id'] !== '') {
            $query->where('transactions.account_id', $filters['account_id']);
        }

        if (($filters['currency'] ?? null) !== null && $filters['currency'] !== '') {
            $query->where('accounts.currency', $filters['currency']);
        }

        if (($filters['category_id'] ?? null) !== null && $filters['category_id'] !== '') {
            $query->where('transactions.category_id', $filters['category_id']);
        }

        $type = $filters['transaction_type'] ?? null;
        $type = $type instanceof TransactionType ? $type->value : $type;

        if (is_string($type) && $type !== '') {
            $query->where('transactions.transaction_type', $type);
        }

        return $query;
    }

    /**
     * @param  array{account_id?: int|string|null, category_id?: int|string|null, transaction_type?: TransactionType|string|null, currency?: string|null}  $filters
     */
    private function transferQuery(User $user, FinancialPeriod $period, array $filters): Builder
    {
        $period->assertTimezone($user);
        $query = DB::table('transfers')
            ->join('accounts as source_accounts', function (JoinClause $join): void {
                $join->on('transfers.source_account_id', '=', 'source_accounts.id')
                    ->on('transfers.user_id', '=', 'source_accounts.user_id');
            })
            ->join('accounts as destination_accounts', function (JoinClause $join): void {
                $join->on('transfers.destination_account_id', '=', 'destination_accounts.id')
                    ->on('transfers.user_id', '=', 'destination_accounts.user_id');
            })
            ->where('transfers.user_id', $user->id)
            ->whereBetween('transfers.transfer_date', [$period->startDate, $period->endDate]);

        if (($filters['account_id'] ?? null) !== null && $filters['account_id'] !== '') {
            $query->where(function (Builder $accountQuery) use ($filters): void {
                $accountQuery->where('transfers.source_account_id', $filters['account_id'])
                    ->orWhere('transfers.destination_account_id', $filters['account_id']);
            });
        }

        if (($filters['currency'] ?? null) !== null && $filters['currency'] !== '') {
            $query->where(function (Builder $currencyQuery) use ($filters): void {
                $currencyQuery->where('source_accounts.currency', $filters['currency'])
                    ->orWhere('destination_accounts.currency', $filters['currency']);
            });
        }

        return $query;
    }

    /**
     * @param  array{account_id?: int|string|null, category_id?: int|string|null, transaction_type?: TransactionType|string|null, currency?: string|null}  $filters
     * @return array<string, array{income: string, expense: string, net: string}>
     */
    private function transactionTotals(User $user, FinancialPeriod $period, array $filters): array
    {
        $totals = [];

        $this->transactionQuery($user, $period, $filters)
            ->select('transactions.id', 'transactions.transaction_type', 'accounts.currency')
            ->selectRaw('CAST(transactions.amount AS CHAR) AS amount_decimal')
            ->orderBy('transactions.id')
            ->chunkById(self::ROW_BATCH_SIZE, function ($transactions) use (&$totals): void {
                foreach ($transactions as $transaction) {
                    $this->addAmount($totals, (string) $transaction->currency, (string) $transaction->transaction_type, (string) $transaction->amount_decimal);
                }
            }, 'transactions.id', 'id');

        $this->finalizeTotals($totals);

        return $totals;
    }

    /**
     * @param  array<string, array<string, string>>  $current
     * @param  array<string, array<string, string>>  $previous
     * @return array<string, array<string, array{current: string, previous: string, difference: string, percentage_change: ?string}>>
     */
    private function compareGroups(array $current, array $previous): array
    {
        $comparison = [];
        $currencies = array_unique([...array_keys($current), ...array_keys($previous)]);

        foreach ($currencies as $currency) {
            $metrics = array_unique([...array_keys($current[$currency] ?? []), ...array_keys($previous[$currency] ?? [])]);

            foreach ($metrics as $metric) {
                $currentAmount = $current[$currency][$metric] ?? '0.0000';
                $previousAmount = $previous[$currency][$metric] ?? '0.0000';
                $comparison[$currency][$metric] = [
                    'current' => $currentAmount,
                    'previous' => $previousAmount,
                    'difference' => $this->arithmetic->subtractSigned($currentAmount, $previousAmount),
                    'percentage_change' => $this->arithmetic->percentageChange($currentAmount, $previousAmount),
                ];
            }
        }

        return $comparison;
    }

    /** @param array<string, array<string, string>> $totals */
    private function addAmount(array &$totals, string $currency, string $type, string $amount): void
    {
        $totals[$currency][$type] ??= '0.0000';
        $totals[$currency][$type] = $this->arithmetic->add($totals[$currency][$type], $amount);
    }

    /** @param array<string, array<string, string>> $totals */
    private function finalizeTotals(array &$totals): void
    {
        foreach ($totals as $currency => $amounts) {
            $income = $amounts['income'] ?? '0.0000';
            $expense = $amounts['expense'] ?? '0.0000';
            $totals[$currency] = [
                'income' => $income,
                'expense' => $expense,
                'net' => $this->arithmetic->subtractSigned($income, $expense),
            ];
        }
    }

    private function safeCsvText(string $value): string
    {
        return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1
            ? "'".$value
            : $value;
    }

    private function formatCsvAmount(string $currency, string $amount): string
    {
        $precision = CurrencyRegistry::precisionFor($currency);

        if ($precision === null) {
            throw new \InvalidArgumentException('Cannot export an amount for an unsupported currency.');
        }

        $formatted = $this->arithmetic->formatAtPrecision($amount, $precision);

        if (str_contains($formatted, '.')) {
            $formatted = rtrim(rtrim($formatted, '0'), '.');
        }

        return $formatted;
    }
}

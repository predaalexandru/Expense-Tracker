<?php

namespace App\Support;

use Illuminate\Pagination\LengthAwarePaginator;

class FinancialReportPresenter
{
    public function __construct(private readonly DecimalAmountArithmetic $arithmetic) {}

    /**
     * @param array{
     *     totals: array<string, array{income: string, expense: string, net: string}>,
     *     categories: array<string, array<string, array<string, array{category_id: int|null, name: string, amount: string, share_percentage: ?string}>>>,
     *     monthly: array<string, array<string, array{income: string, expense: string}>>,
     *     transfers: array<string, array{outgoing: string, incoming: string}>
     * } $report
     * @param array{
     *     current_period: array{start_date: string, end_date: string},
     *     previous_period: array{start_date: string, end_date: string},
     *     transactions: array<string, array<string, array{current: string, previous: string, difference: string, percentage_change: ?string}>>,
     *     transfers: array<string, array<string, array{current: string, previous: string, difference: string, percentage_change: ?string}>>
     * } $comparison
     * @return array{
     *     currencies: array<string, array{totals: array<string, string>, comparison: array<string, array{current: string, previous: string, difference: string, percentage_change: ?string}>, categories: array<string, array<int, array{category_id: int|null, name: string, amount: string, share_percentage: ?string}>>}>,
     *     evolution: array<string, array<int, array{month: string, income: string, expense: string, income_width: string, expense_width: string}>>,
     *     transfer_totals: array<string, array{outgoing: string, incoming: string}>,
     *     current_period: array{start_date: string, end_date: string},
     *     previous_period: array{start_date: string, end_date: string}
     * }
     */
    public function present(array $report, array $comparison): array
    {
        $currencies = array_unique([
            ...array_keys($report['totals']),
            ...array_keys($comparison['transactions']),
            ...array_keys($report['transfers']),
        ]);
        sort($currencies);
        $presentedCurrencies = [];

        foreach ($currencies as $currency) {
            $rawTotals = $report['totals'][$currency] ?? ['income' => '0.0000', 'expense' => '0.0000', 'net' => '0.0000'];
            $presentedTotals = [];
            $presentedComparison = [];

            foreach (['income', 'expense', 'net'] as $metric) {
                $presentedTotals[$metric] = $this->formatAmount($currency, $rawTotals[$metric]);
                $comparisonValues = $comparison['transactions'][$currency][$metric] ?? [
                    'current' => $rawTotals[$metric],
                    'previous' => '0.0000',
                    'difference' => '0.0000',
                    'percentage_change' => null,
                ];
                $presentedComparison[$metric] = [
                    'current' => $this->formatAmount($currency, $comparisonValues['current']),
                    'previous' => $this->formatAmount($currency, $comparisonValues['previous']),
                    'difference' => $this->formatAmount($currency, $comparisonValues['difference']),
                    'percentage_change' => $comparisonValues['percentage_change'],
                ];
            }

            $categories = [];

            foreach (['income', 'expense'] as $type) {
                $categories[$type] = [];

                foreach ($report['categories'][$currency][$type] ?? [] as $category) {
                    $categories[$type][] = [
                        ...$category,
                        'amount' => $this->formatAmount($currency, $category['amount']),
                    ];
                }
            }

            $presentedCurrencies[$currency] = [
                'totals' => $presentedTotals,
                'comparison' => $presentedComparison,
                'categories' => $categories,
            ];
        }

        $transferTotals = [];

        foreach ($report['transfers'] as $currency => $totals) {
            $transferTotals[$currency] = [
                'outgoing' => $this->formatAmount($currency, $totals['outgoing']),
                'incoming' => $this->formatAmount($currency, $totals['incoming']),
            ];
        }

        return [
            'currencies' => $presentedCurrencies,
            'evolution' => $this->presentEvolution($report['monthly'], $currencies),
            'transfer_totals' => $transferTotals,
            'current_period' => $comparison['current_period'],
            'previous_period' => $comparison['previous_period'],
        ];
    }

    /** @param LengthAwarePaginator<int, object> $transfers
     * @return LengthAwarePaginator<int, object>
     */
    public function formatTransferDetails(LengthAwarePaginator $transfers): LengthAwarePaginator
    {
        $transfers->setCollection($transfers->getCollection()->map(function (object $transfer): object {
            $transfer->source_amount_display = $this->formatAmount($transfer->source_currency, (string) $transfer->source_amount_decimal);
            $transfer->destination_amount_display = $this->formatAmount($transfer->destination_currency, (string) $transfer->destination_amount_decimal);

            return $transfer;
        }));

        return $transfers;
    }

    /** @param array<string, array<string, array{income: string, expense: string}>> $monthly
     * @param  array<int, string>  $currencies
     * @return array<string, array<int, array{month: string, income: string, expense: string, income_width: string, expense_width: string}>>
     */
    private function presentEvolution(array $monthly, array $currencies): array
    {
        $monthKeys = array_keys($monthly);
        sort($monthKeys);
        $evolution = [];

        foreach ($currencies as $currency) {
            $maximum = '0.0000';

            foreach ($monthKeys as $monthKey) {
                foreach (['income', 'expense'] as $type) {
                    $amount = $monthly[$monthKey][$currency][$type] ?? '0.0000';

                    if ($this->arithmetic->compare($amount, $maximum) > 0) {
                        $maximum = $amount;
                    }
                }
            }

            foreach ($monthKeys as $monthKey) {
                $income = $monthly[$monthKey][$currency]['income'] ?? '0.0000';
                $expense = $monthly[$monthKey][$currency]['expense'] ?? '0.0000';
                $evolution[$currency][] = [
                    'month' => $monthKey,
                    'income' => $this->formatAmount($currency, $income),
                    'expense' => $this->formatAmount($currency, $expense),
                    'income_width' => $maximum === '0.0000' ? '0.0' : $this->arithmetic->percentageUsed($income, $maximum),
                    'expense_width' => $maximum === '0.0000' ? '0.0' : $this->arithmetic->percentageUsed($expense, $maximum),
                ];
            }
        }

        return $evolution;
    }

    private function formatAmount(string $currency, string $amount): string
    {
        $precision = CurrencyRegistry::precisionFor($currency);

        if ($precision === null) {
            throw new \InvalidArgumentException('Cannot format a report amount for an unsupported currency.');
        }

        return $this->arithmetic->formatAtPrecision($amount, $precision);
    }
}

<?php

namespace App\Support;

use App\Models\Budget;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class BudgetSpendingCalculator
{
    public function __construct(private DecimalAmountArithmetic $arithmetic) {}

    /**
     * @return array{spent: string, remaining: string, percentage: string, is_over_budget: bool}
     */
    public function summarize(Budget $budget): array
    {
        return $this->summarizeMany([$budget])[$budget->id];
    }

    /**
     * @param  iterable<Budget>  $budgets
     * @return array<int, array{spent: string, remaining: string, percentage: string, is_over_budget: bool}>
     */
    public function summarizeMany(iterable $budgets): array
    {
        $budgetList = [];
        $budgetsByCategoryCurrency = [];
        $spentByBudget = [];

        foreach ($budgets as $budget) {
            $budgetList[(int) $budget->id] = $budget;
            $spentByBudget[(int) $budget->id] = '0.0000';
            $lookupKey = $this->lookupKey((int) $budget->user_id, (int) $budget->category_id, $budget->currency);
            $budgetsByCategoryCurrency[$lookupKey][] = $budget;
        }

        if ($budgetList === []) {
            return [];
        }

        $query = DB::table('transactions')
            ->join('accounts', function (JoinClause $join): void {
                $join->on('transactions.account_id', '=', 'accounts.id')
                    ->on('transactions.user_id', '=', 'accounts.user_id');
            })
            ->where('transactions.transaction_type', 'expense')
            ->where(function (Builder $query) use ($budgetList): void {
                foreach ($budgetList as $budget) {
                    $query->orWhere(function (Builder $budgetQuery) use ($budget): void {
                        $budgetQuery
                            ->where('transactions.user_id', $budget->user_id)
                            ->where('transactions.category_id', $budget->category_id)
                            ->where('accounts.currency', $budget->currency)
                            ->where('transactions.transaction_date', '>=', $budget->period_start->format('Y-m-d'))
                            ->where('transactions.transaction_date', '<=', $budget->period_end->format('Y-m-d'));
                    });
                }
            })
            ->select('transactions.id', 'transactions.user_id', 'transactions.category_id', 'transactions.transaction_date', 'accounts.currency')
            ->selectRaw('CAST(transactions.amount AS CHAR) AS amount_decimal')
            ->orderBy('transactions.id');

        $query->chunkById(500, function ($transactions) use (&$spentByBudget, $budgetsByCategoryCurrency): void {
            foreach ($transactions as $transaction) {
                $lookupKey = $this->lookupKey((int) $transaction->user_id, (int) $transaction->category_id, $transaction->currency);
                $candidateBudgets = $budgetsByCategoryCurrency[$lookupKey] ?? [];

                foreach ($candidateBudgets as $budget) {
                    $transactionDate = (string) $transaction->transaction_date;

                    if ($transactionDate >= $budget->period_start->format('Y-m-d')
                        && $transactionDate <= $budget->period_end->format('Y-m-d')) {
                        $spentByBudget[(int) $budget->id] = $this->arithmetic->add(
                            $spentByBudget[(int) $budget->id],
                            (string) $transaction->amount_decimal,
                        );
                    }
                }
            }
        }, 'transactions.id', 'id');

        $summaries = [];

        foreach ($budgetList as $budgetId => $budget) {
            $spent = $spentByBudget[$budgetId];
            $limit = (string) $budget->amount_limit;
            $summaries[$budgetId] = [
                'spent' => $spent,
                'remaining' => $this->arithmetic->subtract($limit, $spent),
                'percentage' => $this->arithmetic->percentageUsed($spent, $limit),
                'is_over_budget' => $this->arithmetic->compare($spent, $limit) > 0,
            ];
        }

        return $summaries;
    }

    private function lookupKey(int $userId, int $categoryId, string $currency): string
    {
        return $userId.'|'.$categoryId.'|'.$currency;
    }
}

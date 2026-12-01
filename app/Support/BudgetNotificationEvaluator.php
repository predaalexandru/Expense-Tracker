<?php

namespace App\Support;

use App\Models\Budget;
use App\Models\BudgetNotificationState;
use App\Models\User;
use App\Notifications\BudgetExceeded;
use App\Notifications\BudgetThresholdReached;
use Illuminate\Support\Facades\DB;

class BudgetNotificationEvaluator
{
    public function __construct(
        private readonly BudgetSpendingCalculator $calculator,
        private readonly DecimalAmountArithmetic $arithmetic,
    ) {}

    /** @param list<array{transaction_type: string, account_id: int, category_id: ?int, transaction_date: string}> $snapshots */
    public function evaluateTransactionChanges(User $user, array $snapshots): void
    {
        $budgetIds = $this->lockAffectedBudgets($user, $snapshots);
        $this->evaluateLockedBudgets($user, $budgetIds);
    }

    /** @param list<array{transaction_type: string, account_id: int, category_id: ?int, transaction_date: string}> $snapshots
     * @return list<int>
     */
    public function lockAffectedBudgets(User $user, array $snapshots): array
    {
        $periodStart = now($user->timezone)->startOfMonth()->toDateString();
        $periodEnd = now($user->timezone)->endOfMonth()->toDateString();
        $budgetIds = [];

        foreach ($snapshots as $snapshot) {
            if ($snapshot['transaction_type'] !== 'expense' || $snapshot['category_id'] === null) {
                continue;
            }

            if (substr($snapshot['transaction_date'], 0, 7) !== substr($periodStart, 0, 7)) {
                continue;
            }

            $currency = DB::table('accounts')
                ->where('user_id', $user->id)
                ->where('id', $snapshot['account_id'])
                ->value('currency');

            if ($currency === null) {
                continue;
            }

            $ids = Budget::query()
                ->where('user_id', $user->id)
                ->where('category_id', $snapshot['category_id'])
                ->where('currency', $currency)
                ->where('period_start', $periodStart)
                ->where('period_end', $periodEnd)
                ->pluck('id');

            foreach ($ids as $id) {
                $budgetIds[(int) $id] = (int) $id;
            }
        }

        sort($budgetIds);

        foreach ($budgetIds as $budgetId) {
            Budget::query()->where('user_id', $user->id)->whereKey($budgetId)->lockForUpdate()->first();
        }

        return array_values($budgetIds);
    }

    /** @param list<int> $budgetIds */
    public function evaluateLockedBudgets(User $user, array $budgetIds): void
    {
        foreach ($budgetIds as $budgetId) {
            $budget = Budget::query()->where('user_id', $user->id)->whereKey($budgetId)->lockForUpdate()->first();

            if ($budget !== null) {
                $this->evaluateLockedBudget($budget);
            }
        }
    }

    public function lockForRecurringRule(User $user, int $categoryId, int $accountId): array
    {
        $periodStart = now($user->timezone)->startOfMonth()->toDateString();
        $periodEnd = now($user->timezone)->endOfMonth()->toDateString();
        $currency = DB::table('accounts')->where('user_id', $user->id)->where('id', $accountId)->value('currency');

        if ($currency === null) {
            return [];
        }

        $budgetIds = Budget::query()
            ->where('user_id', $user->id)
            ->where('category_id', $categoryId)
            ->where('currency', $currency)
            ->where('period_start', $periodStart)
            ->where('period_end', $periodEnd)
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        foreach ($budgetIds as $budgetId) {
            Budget::query()->where('user_id', $user->id)->whereKey($budgetId)->lockForUpdate()->first();
        }

        return $budgetIds;
    }

    public function evaluateBudget(Budget $budget): void
    {
        DB::transaction(function () use ($budget): void {
            $lockedBudget = Budget::query()
                ->where('user_id', $budget->user_id)
                ->whereKey($budget->id)
                ->lockForUpdate()
                ->first();

            if ($lockedBudget !== null) {
                $this->evaluateLockedBudget($lockedBudget);
            }
        }, attempts: 3);
    }

    private function evaluateLockedBudget(Budget $budget): void
    {
        $user = User::query()->whereKey($budget->user_id)->first();

        if ($user === null || $budget->period_start->format('Y-m') !== now($user->timezone)->format('Y-m')) {
            return;
        }

        $spent = $this->calculator->summarize($budget)['spent'];
        $atWarning = $this->arithmetic->isAtLeastPercentage($spent, (string) $budget->amount_limit, 80);
        $exceeded = $this->arithmetic->compare($spent, (string) $budget->amount_limit) > 0;

        $this->updateState($budget, 'threshold_80', $atWarning, $exceeded);
        $this->updateState($budget, 'exceeded_100', $exceeded, $exceeded);
    }

    private function updateState(Budget $budget, string $alertType, bool $active, bool $isExceeded): void
    {
        $state = BudgetNotificationState::query()->firstOrNew([
            'budget_id' => $budget->id,
            'alert_type' => $alertType,
        ]);
        $wasActive = $state->exists && $state->is_active;

        if ($active === $wasActive) {
            return;
        }

        $state->user_id = $budget->user_id;
        $state->is_active = $active;
        $state->crossed_at = $active ? now() : null;
        $state->save();

        if (! $active || $wasActive) {
            return;
        }

        $user = User::query()->whereKey($budget->user_id)->first();

        if ($user === null || ! $user->notifications_budget_enabled) {
            return;
        }

        if ($alertType === 'threshold_80' && ! $isExceeded) {
            $user->notify(new BudgetThresholdReached($budget->id, $budget->currency));
        } elseif ($alertType === 'exceeded_100') {
            $user->notify(new BudgetExceeded($budget->id, $budget->currency));
        }
    }
}

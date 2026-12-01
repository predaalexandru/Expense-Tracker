<?php

namespace App\Support;

use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\RecurringTransactionsGenerated;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RecurringTransactionGenerator
{
    private const int INSERT_BATCH_SIZE = 100;

    public function __construct(
        private readonly RecurrenceSchedule $schedule,
        private readonly BudgetNotificationEvaluator $budgetNotifications,
    ) {}

    public function generateForUser(int $userId): int
    {
        return DB::transaction(function () use ($userId): int {
            $user = User::query()->whereKey($userId)->lockForUpdate()->first();

            if ($user === null) {
                return 0;
            }

            $localDate = $this->schedule->todayFor($user);
            $generatedCount = 0;
            $generatedDates = [];
            $budgetSnapshots = [];

            RecurringTransaction::query()
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->where(function (Builder $query) use ($localDate): void {
                    $query->eligibleForExecutionOn($localDate)
                        ->orWhere(fn (Builder $expired): Builder => $expired
                            ->whereNotNull('end_date')
                            ->where('end_date', '<', $localDate));
                })
                ->orderBy('id')
                ->lockForUpdate()
                ->chunkById(self::INSERT_BATCH_SIZE, function ($rules) use (&$generatedCount, &$generatedDates, &$budgetSnapshots, $localDate, $user): void {
                    foreach ($rules as $rule) {
                        if ($rule->transaction_type->value === 'expense' && $rule->category_id !== null) {
                            $this->budgetNotifications->lockForRecurringRule($user, (int) $rule->category_id, (int) $rule->account_id);
                        }

                        $result = $this->generateRule($rule, $localDate);
                        $generatedCount += $result['count'];
                        array_push($generatedDates, ...$result['dates']);

                        if ($rule->transaction_type->value === 'expense') {
                            foreach ($result['dates'] as $scheduledDate) {
                                $budgetSnapshots[] = [
                                    'transaction_type' => 'expense',
                                    'account_id' => $rule->account_id,
                                    'category_id' => $rule->category_id,
                                    'transaction_date' => $scheduledDate,
                                ];
                            }
                        }
                    }
                });

            if ($budgetSnapshots !== []) {
                $this->budgetNotifications->evaluateTransactionChanges($user, $budgetSnapshots);
            }

            if ($generatedCount > 0 && $user->notifications_recurring_enabled) {
                sort($generatedDates);
                $user->notify(new RecurringTransactionsGenerated($generatedCount, $generatedDates[0], $generatedDates[array_key_last($generatedDates)]));
            }

            return $generatedCount;
        }, attempts: 3);
    }

    /** @return array{count: int, dates: list<string>} */
    private function generateRule(RecurringTransaction $rule, string $localDate): array
    {
        $startDate = $rule->start_date->toDateString();
        $endDate = $rule->end_date?->toDateString();
        $cursor = $rule->next_execution_date->toDateString();
        $lastProcessedDate = null;
        $nextDate = $cursor;
        $generatedCount = 0;
        $insertedDates = [];
        $batch = [];
        $batchDates = [];

        while ($cursor <= $localDate && ($endDate === null || $cursor <= $endDate)) {
            $batch[] = [
                'user_id' => $rule->user_id,
                'account_id' => $rule->account_id,
                'category_id' => $rule->category_id,
                'recurring_transaction_id' => $rule->id,
                'scheduled_for' => $cursor,
                'transaction_type' => $rule->transaction_type->value,
                'amount' => $rule->getRawOriginal('amount'),
                'transaction_date' => $cursor,
                'description' => $rule->description,
                'notes' => $rule->notes,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $batchDates[] = $cursor;
            $lastProcessedDate = $cursor;
            $nextDate = $this->schedule->nextAfter(
                $cursor,
                $startDate,
                $rule->frequency,
                $rule->interval,
                $endDate,
            );

            if (count($batch) >= self::INSERT_BATCH_SIZE) {
                $result = $this->persistBatch($rule, $batch, $batchDates);
                $generatedCount += $result['count'];
                array_push($insertedDates, ...$result['dates']);
                $batch = [];
                $batchDates = [];
            }

            if ($nextDate === null) {
                break;
            }

            $cursor = $nextDate;
        }

        if ($batch !== []) {
            $result = $this->persistBatch($rule, $batch, $batchDates);
            $generatedCount += $result['count'];
            array_push($insertedDates, ...$result['dates']);
        }

        if ($lastProcessedDate !== null) {
            $hasFutureOccurrence = $nextDate !== null;
            $rule->update([
                'next_execution_date' => $nextDate ?? $lastProcessedDate,
                'is_active' => $hasFutureOccurrence,
            ]);
        } elseif ($endDate !== null && $endDate < $localDate) {
            $rule->update(['is_active' => false]);
        }

        return ['count' => $generatedCount, 'dates' => $insertedDates];
    }

    /**
     * @param  list<array<string, mixed>>  $batch
     * @param  list<string>  $scheduledDates
     * @return array{count: int, dates: list<string>}
     */
    private function persistBatch(RecurringTransaction $rule, array $batch, array $scheduledDates): array
    {
        $existingDates = Transaction::query()
            ->where('user_id', $rule->user_id)
            ->where('recurring_transaction_id', $rule->id)
            ->whereIn('scheduled_for', $scheduledDates)
            ->pluck('scheduled_for')
            ->map(fn ($date): string => (string) $date)
            ->all();
        $newDates = array_values(array_diff($scheduledDates, $existingDates));
        $insertedCount = DB::table('transactions')->insertOrIgnore($batch);
        $persistedCount = Transaction::query()
            ->where('user_id', $rule->user_id)
            ->where('recurring_transaction_id', $rule->id)
            ->whereIn('scheduled_for', $scheduledDates)
            ->count();

        if ($persistedCount !== count($batch)) {
            throw new RuntimeException("Recurring transaction [{$rule->id}] could not persist every scheduled occurrence.");
        }

        if ($insertedCount !== count($newDates)) {
            throw new RuntimeException("Recurring transaction [{$rule->id}] inserted an unexpected number of scheduled occurrences.");
        }

        return ['count' => $insertedCount, 'dates' => $newDates];
    }
}

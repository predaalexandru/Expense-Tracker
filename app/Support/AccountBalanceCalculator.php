<?php

namespace App\Support;

use App\Models\Account;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;

class AccountBalanceCalculator
{
    private const int ROW_BATCH_SIZE = 500;

    public function __construct(private readonly DecimalAmountArithmetic $arithmetic) {}

    public function calculateForAccount(User $user, Account $account): string
    {
        $this->assertAccountOwnership($user, $account);

        return $this->calculateForAccounts($user, new EloquentCollection([$account]))[$account->id];
    }

    /**
     * @param  EloquentCollection<int, Account>  $accounts
     * @return array<int, string>
     */
    public function calculateForAccounts(User $user, EloquentCollection $accounts): array
    {
        foreach ($accounts as $account) {
            $this->assertAccountOwnership($user, $account);
        }

        if ($accounts->isEmpty()) {
            return [];
        }

        $balances = [];
        $accountsById = [];

        foreach ($accounts as $account) {
            $balances[(int) $account->id] = (string) $account->opening_balance;
            $accountsById[(int) $account->id] = $account;
        }
        $accountIds = array_keys($balances);

        $transactionQuery = DB::table('transactions')
            ->where('user_id', $user->id)
            ->whereIn('account_id', $accountIds)
            ->select('id', 'account_id', 'transaction_type')
            ->selectRaw('CAST(amount AS CHAR) AS amount_decimal')
            ->orderBy('id');

        $transactionQuery->chunkById(self::ROW_BATCH_SIZE, function ($transactions) use (&$balances): void {
            foreach ($transactions as $transaction) {
                $accountId = (int) $transaction->account_id;

                if (! array_key_exists($accountId, $balances)) {
                    continue;
                }

                $amount = (string) $transaction->amount_decimal;
                $balances[$accountId] = $transaction->transaction_type === 'income'
                    ? $this->arithmetic->addSigned($balances[$accountId], $amount)
                    : $this->arithmetic->subtractSigned($balances[$accountId], $amount);
            }
        }, 'transactions.id', 'id');

        $transferQuery = DB::table('transfers')->where('user_id', $user->id);
        $transferQuery->where(function ($query) use ($accountIds): void {
            $query->whereIn('source_account_id', $accountIds)
                ->orWhereIn('destination_account_id', $accountIds);
        });

        $transferQuery->select('id', 'source_account_id', 'destination_account_id')
            ->selectRaw('CAST(source_amount AS CHAR) AS source_amount_decimal')
            ->selectRaw('CAST(destination_amount AS CHAR) AS destination_amount_decimal')
            ->orderBy('id');

        $transferQuery->chunkById(self::ROW_BATCH_SIZE, function ($transfers) use (&$balances): void {
            foreach ($transfers as $transfer) {
                $sourceAccountId = (int) $transfer->source_account_id;
                $destinationAccountId = (int) $transfer->destination_account_id;

                if (array_key_exists($sourceAccountId, $balances)) {
                    $balances[$sourceAccountId] = $this->arithmetic->subtractSigned(
                        $balances[$sourceAccountId],
                        (string) $transfer->source_amount_decimal,
                    );
                }

                if (array_key_exists($destinationAccountId, $balances)) {
                    $balances[$destinationAccountId] = $this->arithmetic->addSigned(
                        $balances[$destinationAccountId],
                        (string) $transfer->destination_amount_decimal,
                    );
                }
            }
        }, 'transfers.id', 'id');

        foreach ($balances as $accountId => $balance) {
            $balances[$accountId] = $this->formatAmountForAccount($accountsById[$accountId], $balance);
        }

        return $balances;
    }

    public function formatAmountForAccount(Account $account, string $amount): string
    {
        $precision = CurrencyRegistry::precisionFor($account->currency);

        if ($precision === null) {
            throw new \InvalidArgumentException('Cannot format an amount for an unsupported account currency.');
        }

        return $this->arithmetic->formatAtPrecision($amount, $precision);
    }

    private function assertAccountOwnership(User $user, Account $account): void
    {
        if ((int) $account->user_id !== (int) $user->id) {
            throw new \InvalidArgumentException('Cannot calculate balances for another user’s account.');
        }
    }
}

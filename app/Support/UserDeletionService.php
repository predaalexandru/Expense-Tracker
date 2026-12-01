<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use LogicException;
use RuntimeException;

class UserDeletionService
{
    public function delete(User $user): void
    {
        $connectionName = $this->connectionNameFor($user);
        $connection = DB::connection($connectionName);
        $this->assertTransactionalTables($connection);

        $connection->transaction(function () use ($connection, $connectionName, $user): void {
            $lockedUser = User::on($connectionName)
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedUser === null) {
                return;
            }

            $userId = $lockedUser->getKey();

            $connection->table('notifications')
                ->where('notifiable_type', $lockedUser->getMorphClass())
                ->where('notifiable_id', $userId)
                ->delete();

            if (config('session.driver') === 'database') {
                $connection->table(config('session.table', 'sessions'))
                    ->where('user_id', $userId)
                    ->delete();
            }

            $passwordBroker = config('auth.defaults.passwords', 'users');
            $tokenTable = config("auth.passwords.{$passwordBroker}.table", 'password_reset_tokens');

            $connection->table($tokenTable)
                ->where('email', $lockedUser->email)
                ->delete();

            $connection->table('budget_notification_states')
                ->where('user_id', $userId)
                ->delete();

            $connection->table('transactions')->where('user_id', $userId)->delete();
            $connection->table('transfers')->where('user_id', $userId)->delete();
            $connection->table('budgets')->where('user_id', $userId)->delete();
            $connection->table('recurring_transactions')->where('user_id', $userId)->delete();

            $this->deleteCategoriesFromLeaves($connection, (int) $userId);

            $connection->table('accounts')->where('user_id', $userId)->delete();

            $deletedUsers = $connection->table($lockedUser->getTable())
                ->where($lockedUser->getKeyName(), $userId)
                ->delete();

            if ($deletedUsers !== 1) {
                throw new RuntimeException("User [{$userId}] could not be deleted.");
            }
        }, attempts: 3);
    }

    private function connectionNameFor(User $user): string
    {
        $defaultConnection = DB::getDefaultConnection();
        $userConnection = $user->getConnectionName() ?? $defaultConnection;

        if (config('session.driver') === 'database') {
            $sessionConnection = config('session.connection') ?? $defaultConnection;

            if ($sessionConnection !== $userConnection) {
                throw new LogicException('Account deletion requires database sessions to use the user database connection.');
            }

            if (config('session.table', 'sessions') !== 'sessions') {
                throw new LogicException('Account deletion requires the standard sessions table so its user foreign key is enforced.');
            }
        }

        $passwordBroker = config('auth.defaults.passwords', 'users');
        $passwordBrokerConfig = config("auth.passwords.{$passwordBroker}", []);
        $tokenConnection = $passwordBrokerConfig['connection'] ?? $defaultConnection;

        if ($tokenConnection !== $userConnection) {
            throw new LogicException('Account deletion requires password reset tokens to use the user database connection.');
        }

        if (($passwordBrokerConfig['table'] ?? 'password_reset_tokens') !== 'password_reset_tokens') {
            throw new LogicException('Account deletion requires the standard password reset token table so its user foreign key is enforced.');
        }

        return $userConnection;
    }

    private function assertTransactionalTables(Connection $connection): void
    {
        if ($connection->getDriverName() !== 'mysql') {
            return;
        }

        $passwordBroker = config('auth.defaults.passwords', 'users');
        $tokenTable = config("auth.passwords.{$passwordBroker}.table", 'password_reset_tokens');
        $tableNames = [
            'users',
            'notifications',
            'budget_notification_states',
            'transactions',
            'transfers',
            'budgets',
            'recurring_transactions',
            'categories',
            'accounts',
            $tokenTable,
        ];

        if (config('session.driver') === 'database') {
            $tableNames[] = config('session.table', 'sessions');
        }

        $placeholders = implode(', ', array_fill(0, count($tableNames), '?'));
        $enginesByTable = collect($connection->select(
            "SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ({$placeholders})",
            $tableNames,
        ))->mapWithKeys(fn (object $table): array => [$table->TABLE_NAME => $table->ENGINE]);

        foreach (array_unique($tableNames) as $tableName) {
            if ($enginesByTable->get($tableName) !== 'InnoDB') {
                throw new LogicException("Account deletion requires the [{$tableName}] table to use InnoDB.");
            }
        }
    }

    private function deleteCategoriesFromLeaves(Connection $connection, int $userId): void
    {
        while (true) {
            $leafCategoryIds = $connection->table('categories as parent')
                ->where('parent.user_id', $userId)
                ->whereNotExists(function ($query) use ($userId): void {
                    $query->selectRaw('1')
                        ->from('categories as child')
                        ->whereColumn('child.parent_id', 'parent.id')
                        ->where('child.user_id', $userId);
                })
                ->pluck('parent.id');

            if ($leafCategoryIds->isEmpty()) {
                $hasRemainingCategories = $connection->table('categories')
                    ->where('user_id', $userId)
                    ->exists();

                if ($hasRemainingCategories) {
                    throw new RuntimeException("User [{$userId}] has a cyclic category hierarchy that cannot be deleted safely.");
                }

                return;
            }

            $deletedCount = $connection->table('categories')
                ->where('user_id', $userId)
                ->whereIn('id', $leafCategoryIds)
                ->delete();

            if ($deletedCount === 0) {
                throw new RuntimeException("Categories for user [{$userId}] could not be deleted safely.");
            }
        }
    }
}

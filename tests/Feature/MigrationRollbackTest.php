<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class MigrationRollbackTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() === 'mysql') {
            $this->prepareMySqlDdlDatabase();

            return;
        }

        $exitCode = Artisan::call('migrate:fresh', ['--force' => true, '--no-interaction' => true]);

        if ($exitCode !== 0) {
            throw new RuntimeException('Could not prepare the SQLite migration rollback test schema.');
        }
    }

    public function test_account_migration_can_be_rolled_back_and_reapplied(): void
    {
        $accountMigrationPath = database_path('migrations/2026_11_30_091335_create_accounts_table.php');
        $recurringMigrationPath = database_path('migrations/2026_11_30_133112_create_recurring_transactions_table.php');
        $transactionMigrationPath = database_path('migrations/2026_11_30_135815_create_transactions_table.php');
        $transferMigrationPath = database_path('migrations/2026_11_30_143632_create_transfers_table.php');

        $this->withMySqlMigrationDependenciesRemoved(
            [
                ['table' => 'transactions', 'path' => $transactionMigrationPath],
                ['table' => 'transfers', 'path' => $transferMigrationPath],
                ['table' => 'recurring_transactions', 'path' => $recurringMigrationPath],
            ],
            function () use ($accountMigrationPath): void {
                $this->assertSame(0, DB::table('accounts')->count());
                $migration = require $accountMigrationPath;

                if (DB::getDriverName() === 'mysql') {
                    $this->assertMySqlDdlDatabaseReady();
                }
                $migration->down();
                $this->assertFalse(Schema::hasTable('accounts'));

                if (DB::getDriverName() === 'mysql') {
                    $this->assertMySqlDdlDatabaseReady();
                }
                $migration->up();
                $this->assertTrue(Schema::hasTable('accounts'));
                $this->assertTrue(Schema::hasColumns('accounts', [
                    'id',
                    'user_id',
                    'name',
                    'account_type',
                    'currency',
                    'opening_balance',
                    'is_active',
                    'created_at',
                    'updated_at',
                ]));
            },
        );
    }

    public function test_budget_migration_can_be_rolled_back_and_reapplied(): void
    {
        $this->assertTrue(Schema::hasColumns('budgets', [
            'id', 'user_id', 'category_id', 'currency', 'period_start', 'period_end', 'amount_limit', 'created_at', 'updated_at',
        ]));
        $indexes = Schema::getIndexes('budgets');
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['user_id', 'category_id', 'period_start', 'currency']));
        $this->assertTrue(Schema::hasIndex('budgets', ['user_id', 'period_start', 'period_end']));
        $this->assertTrue(Schema::hasIndex('budgets', ['category_id', 'user_id']));

        $budgetMigrationPath = database_path('migrations/2026_11_30_150051_create_budgets_table.php');
        $stateMigrationPath = database_path('migrations/2026_11_30_155352_create_budget_notification_states_table.php');

        $this->withMySqlMigrationDependenciesRemoved(
            [['table' => 'budget_notification_states', 'path' => $stateMigrationPath]],
            function () use ($budgetMigrationPath): void {
                $this->assertSame(0, DB::table('budgets')->count());
                $migration = require $budgetMigrationPath;

                if (DB::getDriverName() === 'mysql') {
                    $this->assertMySqlDdlDatabaseReady();
                }
                $migration->down();
                $this->assertFalse(Schema::hasTable('budgets'));

                if (DB::getDriverName() === 'mysql') {
                    $this->assertMySqlDdlDatabaseReady();
                }
                $migration->up();
                $this->assertTrue(Schema::hasTable('budgets'));
            },
        );
    }

    public function test_category_migration_can_be_rolled_back_and_reapplied(): void
    {
        $indexes = Schema::getIndexes('categories');
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['id', 'user_id']));
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['id', 'user_id', 'category_type']));
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['user_id', 'default_key']));

        $categoryMigrationPath = database_path('migrations/2026_11_30_093945_create_categories_table.php');
        $recurringMigrationPath = database_path('migrations/2026_11_30_133112_create_recurring_transactions_table.php');
        $transactionMigrationPath = database_path('migrations/2026_11_30_135815_create_transactions_table.php');
        $budgetMigrationPath = database_path('migrations/2026_11_30_150051_create_budgets_table.php');
        $stateMigrationPath = database_path('migrations/2026_11_30_155352_create_budget_notification_states_table.php');

        $this->withMySqlMigrationDependenciesRemoved(
            [
                ['table' => 'transactions', 'path' => $transactionMigrationPath],
                ['table' => 'budget_notification_states', 'path' => $stateMigrationPath],
                ['table' => 'budgets', 'path' => $budgetMigrationPath],
                ['table' => 'recurring_transactions', 'path' => $recurringMigrationPath],
            ],
            function () use ($categoryMigrationPath): void {
                $this->assertSame(0, DB::table('categories')->count());
                $migration = require $categoryMigrationPath;

                if (DB::getDriverName() === 'mysql') {
                    $this->assertMySqlDdlDatabaseReady();
                }
                $migration->down();
                $this->assertFalse(Schema::hasTable('categories'));

                if (DB::getDriverName() === 'mysql') {
                    $this->assertMySqlDdlDatabaseReady();
                }
                $migration->up();
                $this->assertTrue(Schema::hasColumns('categories', ['user_id', 'parent_id', 'category_type', 'color', 'icon', 'is_default', 'default_key']));
            },
        );
    }

    public function test_recurring_transaction_migration_can_be_rolled_back_and_reapplied(): void
    {
        $indexes = Schema::getIndexes('recurring_transactions');
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['id', 'user_id']));
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['id', 'user_id', 'transaction_type']));
        $this->assertTrue(Schema::hasIndex('recurring_transactions', ['user_id', 'is_active', 'next_execution_date']));

        $recurringMigrationPath = database_path('migrations/2026_11_30_133112_create_recurring_transactions_table.php');
        $transactionMigrationPath = database_path('migrations/2026_11_30_135815_create_transactions_table.php');

        $this->withMySqlMigrationDependenciesRemoved(
            [['table' => 'transactions', 'path' => $transactionMigrationPath]],
            function () use ($recurringMigrationPath): void {
                $this->assertSame(0, DB::table('recurring_transactions')->count());
                $migration = require $recurringMigrationPath;

                if (DB::getDriverName() === 'mysql') {
                    $this->assertMySqlDdlDatabaseReady();
                }
                $migration->down();
                $this->assertFalse(Schema::hasTable('recurring_transactions'));

                if (DB::getDriverName() === 'mysql') {
                    $this->assertMySqlDdlDatabaseReady();
                }
                $migration->up();
                $this->assertTrue(Schema::hasColumns('recurring_transactions', [
                    'user_id', 'account_id', 'category_id', 'transaction_type', 'amount', 'frequency', 'interval',
                    'start_date', 'end_date', 'next_execution_date', 'description', 'notes', 'is_active',
                ]));
            },
        );
    }

    public function test_transaction_migration_can_be_rolled_back_and_reapplied(): void
    {
        $indexes = Schema::getIndexes('transactions');
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['recurring_transaction_id', 'scheduled_for']));
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['id', 'user_id', 'transaction_type']));
        $this->assertTrue(Schema::hasIndex('transactions', ['user_id', 'transaction_date']));

        $migrationPath = database_path('migrations/2026_11_30_135815_create_transactions_table.php');
        $this->withMySqlMigrationDependenciesRemoved([], function () use ($migrationPath): void {
            $migration = require $migrationPath;
            if (DB::getDriverName() === 'mysql') {
                $this->assertMySqlDdlDatabaseReady();
            }
            $migration->down();
            $this->assertFalse(Schema::hasTable('transactions'));
            if (DB::getDriverName() === 'mysql') {
                $this->assertMySqlDdlDatabaseReady();
            }
            $migration->up();
            $this->assertTrue(Schema::hasColumns('transactions', [
                'user_id', 'account_id', 'category_id', 'recurring_transaction_id', 'scheduled_for', 'transaction_type',
                'amount', 'transaction_date', 'description', 'notes', 'created_at', 'updated_at',
            ]));
        });
    }

    public function test_transfer_migration_can_be_rolled_back_and_reapplied(): void
    {
        $indexes = Schema::getIndexes('transfers');
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['id', 'user_id']));
        $this->assertTrue(Schema::hasIndex('transfers', ['user_id', 'transfer_date']));
        $this->assertTrue(Schema::hasIndex('transfers', ['source_account_id', 'user_id']));
        $this->assertTrue(Schema::hasIndex('transfers', ['destination_account_id', 'user_id']));
        $this->assertTrue(Schema::hasIndex('transfers', ['source_account_id', 'transfer_date']));
        $this->assertTrue(Schema::hasIndex('transfers', ['destination_account_id', 'transfer_date']));
        $this->assertTrue(Schema::hasColumns('transfers', [
            'id', 'user_id', 'source_account_id', 'destination_account_id', 'source_amount', 'destination_amount',
            'exchange_rate', 'transfer_date', 'description', 'notes', 'created_at', 'updated_at',
        ]));

        $migrationPath = database_path('migrations/2026_11_30_143632_create_transfers_table.php');
        $this->withMySqlMigrationDependenciesRemoved([], function () use ($migrationPath): void {
            $migration = require $migrationPath;
            if (DB::getDriverName() === 'mysql') {
                $this->assertMySqlDdlDatabaseReady();
            }
            $migration->down();
            $this->assertFalse(Schema::hasTable('transfers'));
            if (DB::getDriverName() === 'mysql') {
                $this->assertMySqlDdlDatabaseReady();
            }
            $migration->up();
            $this->assertTrue(Schema::hasTable('transfers'));
        });
    }

    public function test_financial_preferences_migration_can_be_rolled_back_and_reapplied(): void
    {
        $user = User::factory()->create();
        $migrationPath = database_path('migrations/2026_11_29_184932_add_financial_preferences_to_users_table.php');

        $this->withMySqlMigrationDependenciesRemoved([], function () use ($migrationPath, $user): void {
            $migration = require $migrationPath;
            if (DB::getDriverName() === 'mysql') {
                $this->assertMySqlDdlDatabaseReady();
            }
            $migration->down();

            $this->assertFalse(Schema::hasColumn('users', 'default_currency'));
            $this->assertFalse(Schema::hasColumn('users', 'timezone'));
            $this->assertFalse(Schema::hasColumn('users', 'locale'));

            if (DB::getDriverName() === 'mysql') {
                $this->assertMySqlDdlDatabaseReady();
            }
            $migration->up();

            $this->assertTrue(Schema::hasColumns('users', ['default_currency', 'timezone', 'locale']));
            $this->assertDatabaseHas('users', [
                'id' => $user->id,
                'default_currency' => 'RON',
                'timezone' => 'Europe/Bucharest',
                'locale' => 'ro',
            ]);
        });
    }

    public function test_authentication_and_account_constraint_migrations_can_be_rolled_back_and_reapplied(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('MySQL-specific authentication and account constraints are verified in the MySQL DDL suite.');
        }

        $this->withMySqlMigrationDependenciesRemoved([], function (): void {
            $sessionMigration = require database_path('migrations/2026_12_01_083635_add_user_foreign_key_to_sessions_table.php');
            $tokenMigration = require database_path('migrations/2026_12_01_083639_add_user_foreign_key_to_password_reset_tokens_table.php');
            $accountTypeMigration = require database_path('migrations/2026_12_01_083700_replace_accounts_account_type_check_with_case_sensitive_constraint.php');

            $this->assertMySqlDdlDatabaseReady();
            $accountTypeMigration->down();
            $this->assertMySqlDdlDatabaseReady();
            $tokenMigration->down();
            $this->assertMySqlDdlDatabaseReady();
            $sessionMigration->down();
            $this->assertMySqlDdlDatabaseReady();
            $sessionMigration->up();
            $this->assertMySqlDdlDatabaseReady();
            $tokenMigration->up();
            $this->assertMySqlDdlDatabaseReady();
            $accountTypeMigration->up();

            $this->assertTrue(DB::table('information_schema.TABLE_CONSTRAINTS')
                ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
                ->where('CONSTRAINT_NAME', 'sessions_user_id_foreign')
                ->exists());
            $this->assertTrue(DB::table('information_schema.TABLE_CONSTRAINTS')
                ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
                ->where('CONSTRAINT_NAME', 'password_reset_tokens_email_user_fk')
                ->exists());
            $this->assertTrue(DB::table('information_schema.TABLE_CONSTRAINTS')
                ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
                ->where('CONSTRAINT_NAME', 'accounts_account_type_check')
                ->exists());
        });
    }
}

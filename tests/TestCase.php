<?php

namespace Tests;

use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\Support\MySqlTestEnvironment;
use Throwable;

abstract class TestCase extends BaseTestCase
{
    private static bool $mysqlDdlDatabaseUnsafe = false;

    private static bool $mysqlDdlDatabasePrepared = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'mysql') {
            return;
        }

        $mode = (string) getenv('MYSQL8_TEST_MODE');
        $target = MySqlTestEnvironment::target($mode);

        if ($mode === 'ddl' && self::$mysqlDdlDatabaseUnsafe) {
            throw new RuntimeException('The MySQL DDL test database was marked unsafe after a failed schema restoration.');
        }

        $connectionConfig = config('database.connections.'.DB::getDefaultConnection());

        if (! is_array($connectionConfig)
            || ($connectionConfig['driver'] ?? null) !== 'mysql'
            || ($connectionConfig['host'] ?? null) !== '127.0.0.1'
            || (string) ($connectionConfig['port'] ?? '') !== '3307'
            || ($connectionConfig['database'] ?? null) !== $target['database']
            || ($connectionConfig['username'] ?? null) !== $target['username']
            || ! in_array($connectionConfig['url'] ?? '', [null, ''], true)) {
            throw new RuntimeException('MySQL tests may only use the database selected by their guarded PHPUnit configuration.');
        }

        $connection = DB::connection();
        $connection->select(
            'SELECT TABLE_NAME FROM information_schema.TABLES '
            .'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = \'BASE TABLE\' AND ENGINE <> \'InnoDB\'',
        );

        MySqlTestEnvironment::assertSafeConnection(
            $connection->getPdo(),
            $mode,
            (string) $connectionConfig['host'],
            $connectionConfig['port'],
        );

        if ($mode === 'ddl') {
            if (self::$mysqlDdlDatabaseUnsafe) {
                throw new RuntimeException('The MySQL DDL test database was marked unsafe after a failed schema restoration.');
            }

            if ($connection->transactionLevel() !== 0 || $connection->getPdo()->inTransaction()) {
                throw new RuntimeException('MySQL DDL rollback tests must not run inside a Laravel or PDO transaction.');
            }
        }
    }

    /**
     * Remove empty MySQL FK dependents in order, exercise a migration, then reset and verify the DDL schema.
     *
     * @param  array<int, array{table: string, path: string}>  $dependentMigrations
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $operation
     * @return TResult
     */
    protected function withMySqlMigrationDependenciesRemoved(array $dependentMigrations, Closure $operation): mixed
    {
        if (DB::getDriverName() !== 'mysql') {
            return $operation();
        }

        $this->assertMySqlDdlDatabaseReady();
        $result = null;
        $testException = null;

        try {
            foreach ($dependentMigrations as $migration) {
                if (! Schema::hasTable($migration['table'])) {
                    continue;
                }

                if (DB::table($migration['table'])->exists()) {
                    throw new RuntimeException('MySQL migration rollback fixtures must be empty before dropping dependent tables.');
                }

                $this->assertMySqlDdlDatabaseReady();
                (require $migration['path'])->down();
            }

            $this->assertMySqlDdlDatabaseReady();
            $result = $operation();
        } catch (Throwable $exception) {
            $testException = $exception;
        }

        try {
            self::$mysqlDdlDatabasePrepared = false;
            $this->resetAndVerifyMySqlDdlDatabase();
        } catch (Throwable $cleanupException) {
            self::$mysqlDdlDatabaseUnsafe = true;

            $message = 'The migration rollback test failed to cleanly reset the DDL database. '
                .'Cleanup error: '.$cleanupException->getMessage();

            if ($testException !== null) {
                $message = 'The migration rollback operation failed: '.$testException->getMessage().' '.$message;
            }

            throw new RuntimeException($message, 0, $testException ?? $cleanupException);
        }

        if ($testException !== null) {
            throw $testException;
        }

        return $result;
    }

    protected function prepareMySqlDdlDatabase(): void
    {
        if (config('database.default') !== 'mysql' || getenv('MYSQL8_TEST_MODE') !== 'ddl') {
            throw new RuntimeException('The DDL migration suite must use its dedicated MySQL PHPUnit configuration.');
        }

        if (self::$mysqlDdlDatabaseUnsafe) {
            throw new RuntimeException('The MySQL DDL test database is unsafe; no further DDL tests may run in this process.');
        }

        if (self::$mysqlDdlDatabasePrepared) {
            try {
                $this->assertMySqlDdlSchemaApplied();
            } catch (Throwable $exception) {
                self::$mysqlDdlDatabaseUnsafe = true;

                throw $exception;
            }

            return;
        }

        try {
            $this->resetAndVerifyMySqlDdlDatabase();
        } catch (Throwable $exception) {
            self::$mysqlDdlDatabaseUnsafe = true;

            throw $exception;
        }
    }

    /**
     * Install a database failure injector and return a cleanup callback.
     *
     * @return Closure(): void
     */
    protected function installDatabaseInsertFailureInjector(string $table, string $message): Closure
    {
        if (! in_array($table, ['notifications', 'transactions'], true)) {
            throw new RuntimeException('Unsupported table for a database failure injector.');
        }

        $driver = DB::getDriverName();
        $suffix = bin2hex(random_bytes(8));
        $triggerName = 'expense_tracker_failure_'.$suffix;

        if ($driver === 'sqlite') {
            $pdo = DB::connection()->getPdo();
            $quotedMessage = $pdo->quote($message);

            if ($quotedMessage === false) {
                throw new RuntimeException('Unable to quote the SQLite failure trigger message.');
            }

            DB::unprepared(
                'CREATE TRIGGER "'.$triggerName.'" BEFORE INSERT ON "'.$table.'" '
                .'BEGIN SELECT RAISE(ABORT, '.$quotedMessage.'); END',
            );

            return static function () use ($triggerName): void {
                DB::unprepared('DROP TRIGGER IF EXISTS "'.$triggerName.'"');
            };
        }

        if ($driver !== 'mysql') {
            throw new RuntimeException('Database failure injection is supported only for SQLite and MySQL tests.');
        }

        $listenerActive = true;

        DB::listen(function (QueryExecuted $query) use ($table, $suffix, &$listenerActive): void {
            if (! $listenerActive
                || preg_match('/^\s*insert(?:\s+ignore)?\s+into\s+[`\"]?'.preg_quote($table, '/').'[`\"]?\s/i', $query->sql) !== 1) {
                return;
            }

            $listenerActive = false;
            DB::statement('INSERT INTO `__expense_tracker_forced_failure_'.$suffix.'` (`id`) VALUES (1)');
        });

        return static function () use (&$listenerActive): void {
            $listenerActive = false;
        };
    }

    protected function assertMySqlDdlDatabaseReady(): void
    {
        if (config('database.default') !== 'mysql' || getenv('MYSQL8_TEST_MODE') !== 'ddl') {
            throw new RuntimeException('DDL schema operations require the dedicated MySQL DDL test configuration.');
        }

        $connection = DB::connection();
        $connectionConfig = $connection->getConfig();

        if ($connection->getDatabaseName() !== 'expense_tracker_mysql8_ddl_test'
            || $connection->transactionLevel() !== 0
            || $connection->getPdo()->inTransaction()) {
            throw new RuntimeException('DDL operations require the dedicated database with no active transaction.');
        }

        MySqlTestEnvironment::assertSafeConnection(
            $connection->getPdo(),
            'ddl',
            (string) ($connectionConfig['host'] ?? ''),
            $connectionConfig['port'] ?? '',
        );
    }

    private function resetAndVerifyMySqlDdlDatabase(): void
    {
        $this->assertMySqlDdlDatabaseReady();

        $connectionName = DB::getDefaultConnection();
        if (Schema::hasTable('migrations')) {
            $resetExitCode = Artisan::call('migrate:reset', [
                '--database' => $connectionName,
                '--force' => true,
                '--no-interaction' => true,
            ]);

            if ($resetExitCode !== 0) {
                throw new RuntimeException('Laravel could not reset the dedicated MySQL DDL test schema.');
            }
        }

        $this->assertMySqlDdlDatabaseReady();
        MySqlTestEnvironment::assertNoUnexpectedSchemaObjects(DB::connection()->getPdo());

        $migrateExitCode = Artisan::call('migrate', [
            '--database' => $connectionName,
            '--force' => true,
            '--no-interaction' => true,
        ]);

        if ($migrateExitCode !== 0) {
            throw new RuntimeException('Laravel could not rebuild the dedicated MySQL DDL test schema.');
        }

        $this->assertMySqlDdlDatabaseReady();

        $this->assertMySqlDdlSchemaApplied();
        self::$mysqlDdlDatabasePrepared = true;
    }

    private function assertMySqlDdlSchemaApplied(): void
    {
        $this->assertMySqlDdlDatabaseReady();

        $expectedMigrations = array_map(
            static fn (string $path): string => pathinfo($path, PATHINFO_FILENAME),
            glob(database_path('migrations/*.php')) ?: [],
        );
        $appliedMigrations = DB::table('migrations')->orderBy('migration')->pluck('migration')->all();
        sort($expectedMigrations);

        if ($appliedMigrations !== $expectedMigrations) {
            throw new RuntimeException('The DDL test schema migration repository does not match the project migration files.');
        }

        MySqlTestEnvironment::assertProjectForeignKeys(DB::connection()->getPdo());
    }
}

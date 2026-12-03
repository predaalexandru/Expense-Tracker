<?php

namespace Tests\Support;

use PDO;
use RuntimeException;

final class MySqlTestEnvironment
{
    /** @return array{database: string, username: string, password_variable: string, minimum_version: string} */
    public static function target(string $mode): array
    {
        $targets = [
            'integration' => [
                'database' => 'expense_tracker_mysql8_test',
                'username' => 'expense_tracker_mysql8_test',
                'password_variable' => 'MYSQL8_TEST_PASSWORD',
                'minimum_version' => '8.0.16',
            ],
            'ddl' => [
                'database' => 'expense_tracker_mysql8_ddl_test',
                'username' => 'expense_tracker_mysql8_ddl_test',
                'password_variable' => 'MYSQL8_DDL_TEST_PASSWORD',
                'minimum_version' => '8.4.0',
            ],
        ];

        if (! isset($targets[$mode])) {
            throw new RuntimeException('The MySQL test mode is missing or invalid.');
        }

        return $targets[$mode];
    }

    public static function assertSafeConnection(PDO $pdo, string $mode, string $host, string|int $port): void
    {
        $target = self::target($mode);

        if ($host !== '127.0.0.1' || (string) $port !== '3307') {
            throw new RuntimeException('MySQL tests require the approved local MySQL endpoint.');
        }

        $server = $pdo->query(
            'SELECT VERSION() AS server_version, DATABASE() AS database_name, '
            .'@@port AS server_port, @@hostname AS server_hostname, '
            .'@@version_comment AS version_comment, @@default_storage_engine AS storage_engine, '
            .'CURRENT_USER() AS authenticated_account',
        )->fetch(PDO::FETCH_ASSOC);

        if (! is_array($server)
            || $server['database_name'] !== $target['database']
            || (int) $server['server_port'] !== 3307
            || trim((string) $server['server_hostname']) === ''
            || $server['authenticated_account'] !== $target['username'].'@127.0.0.1') {
            throw new RuntimeException('The MySQL test connection identity does not match the selected isolated target.');
        }

        $serverVersion = (string) $server['server_version'];
        $serverComment = mb_strtolower((string) $server['version_comment']);

        if (str_contains(mb_strtolower($serverVersion), 'mariadb')
            || version_compare($serverVersion, $target['minimum_version'], '<')
            || ($mode === 'ddl' && preg_match('/^8\.4\.\d+/', $serverVersion) !== 1)
            || ! str_contains($serverComment, 'mysql community server')
            || strtoupper((string) $server['storage_engine']) !== 'INNODB') {
            throw new RuntimeException('The selected test target requires the approved MySQL Community Server and InnoDB configuration.');
        }

        $activeRoles = $pdo->query('SELECT CURRENT_ROLE()')->fetchColumn();

        if (! is_string($activeRoles) || strtoupper($activeRoles) !== 'NONE') {
            throw new RuntimeException('MySQL test accounts must not have active roles.');
        }

        $account = preg_quote($target['username'], '#');
        $database = preg_quote($target['database'], '#');
        $hasDedicatedDatabaseGrant = false;

        foreach ($pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN) as $grant) {
            $grant = (string) $grant;

            if (stripos($grant, 'WITH GRANT OPTION') !== false) {
                throw new RuntimeException('MySQL test accounts must not have GRANT OPTION.');
            }

            if (preg_match('#^GRANT USAGE ON \\*\\.\\* TO `'.$account.'`@`127\\.0\\.0\\.1`$#D', $grant) === 1) {
                continue;
            }

            if (preg_match('#^GRANT ALL PRIVILEGES ON `'.$database.'`\\.\\* TO `'.$account.'`@`127\\.0\\.0\\.1`$#D', $grant) === 1) {
                $hasDedicatedDatabaseGrant = true;

                continue;
            }

            throw new RuntimeException('MySQL test accounts must have privileges only on their selected test database.');
        }

        if (! $hasDedicatedDatabaseGrant) {
            throw new RuntimeException('The MySQL test account is missing its database-scoped privileges.');
        }

        $nonInnoDbTables = $pdo->query(
            'SELECT TABLE_NAME FROM information_schema.TABLES '
            ."WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND ENGINE <> 'InnoDB'",
        )->fetchAll(PDO::FETCH_COLUMN);

        if ($nonInnoDbTables !== []) {
            throw new RuntimeException('All existing MySQL test tables must use InnoDB.');
        }

        $schema = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $externalReferences = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE '
            .'WHERE REFERENCED_TABLE_SCHEMA = ? AND CONSTRAINT_SCHEMA <> ?',
        );
        $externalReferences->execute([$schema, $schema]);

        if ((int) $externalReferences->fetchColumn() !== 0) {
            throw new RuntimeException('The MySQL test database has foreign keys from outside its isolated schema.');
        }
    }

    /**
     * Verify every foreign key declared by the current project migrations.
     */
    public static function assertProjectForeignKeys(PDO $pdo): void
    {
        $schema = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

        if ($schema === '') {
            throw new RuntimeException('The MySQL test connection has no selected schema for foreign-key verification.');
        }

        $actual = self::readForeignKeys($pdo, $schema);
        $differences = self::compareForeignKeys(self::expectedForeignKeys($schema), $actual);

        if ($differences['missing'] !== [] || $differences['unexpected'] !== []) {
            throw new RuntimeException(
                'The rebuilt MySQL DDL schema foreign keys differ from the project migrations. '
                .'Missing: '.json_encode($differences['missing'], JSON_UNESCAPED_SLASHES).'. '
                .'Unexpected: '.json_encode($differences['unexpected'], JSON_UNESCAPED_SLASHES).'.',
            );
        }
    }

    /**
     * Ensure a reset DDL schema contains no residual foreign keys.
     */
    public static function assertNoForeignKeys(PDO $pdo): void
    {
        $schema = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

        if ($schema === '') {
            throw new RuntimeException('The MySQL test connection has no selected schema for foreign-key verification.');
        }

        $actual = self::readForeignKeys($pdo, $schema);
        $differences = self::compareForeignKeys([], $actual);

        if ($differences['unexpected'] !== []) {
            throw new RuntimeException(
                'The reset MySQL DDL schema contains residual foreign keys: '
                .json_encode($differences['unexpected'], JSON_UNESCAPED_SLASHES).'.',
            );
        }
    }

    /**
     * Compare foreign-key definitions as a multiset so duplicate constraints are detected too.
     *
     * @param  array<int, array{constraint_name: string, table: string, columns: array<int, string>, referenced_schema: string, referenced_table: string, referenced_columns: array<int, string>, on_delete: string, on_update: string}>  $expected
     * @param  array<int, array{constraint_name: string, table: string, columns: array<int, string>, referenced_schema: string, referenced_table: string, referenced_columns: array<int, string>, on_delete: string, on_update: string}>  $actual
     * @return array{missing: array<int, array<string, mixed>>, unexpected: array<int, array<string, mixed>>}
     */
    public static function compareForeignKeys(array $expected, array $actual): array
    {
        $expectedCounts = self::countForeignKeyDefinitions($expected);
        $actualCounts = self::countForeignKeyDefinitions($actual);
        $missing = [];
        $unexpected = [];

        foreach (array_unique(array_merge(array_keys($expectedCounts), array_keys($actualCounts))) as $signature) {
            $expectedCount = $expectedCounts[$signature]['count'] ?? 0;
            $actualCount = $actualCounts[$signature]['count'] ?? 0;

            if ($expectedCount > $actualCount) {
                array_push($missing, ...array_fill(0, $expectedCount - $actualCount, $expectedCounts[$signature]['definition']));
            }

            if ($actualCount > $expectedCount) {
                array_push($unexpected, ...array_fill(0, $actualCount - $expectedCount, $actualCounts[$signature]['definition']));
            }
        }

        return ['missing' => $missing, 'unexpected' => $unexpected];
    }

    /**
     * @return array<int, array{constraint_name: string, table: string, columns: array<int, string>, referenced_schema: string, referenced_table: string, referenced_columns: array<int, string>, on_delete: string, on_update: string}>
     */
    public static function expectedForeignKeys(string $schema): array
    {
        $restrict = static fn (string $constraintName, string $table, array $columns, string $referencedTable, array $referencedColumns): array => [
            'constraint_name' => $constraintName,
            'table' => $table,
            'columns' => $columns,
            'referenced_schema' => $schema,
            'referenced_table' => $referencedTable,
            'referenced_columns' => $referencedColumns,
            'on_delete' => 'RESTRICT',
            'on_update' => 'RESTRICT',
        ];

        return [
            $restrict('accounts_user_id_foreign', 'accounts', ['user_id'], 'users', ['id']),
            $restrict('categories_user_id_foreign', 'categories', ['user_id'], 'users', ['id']),
            $restrict('categories_parent_id_user_id_category_type_foreign', 'categories', ['parent_id', 'user_id', 'category_type'], 'categories', ['id', 'user_id', 'category_type']),
            $restrict('recurring_transactions_user_id_foreign', 'recurring_transactions', ['user_id'], 'users', ['id']),
            $restrict('recurring_account_owner_fk', 'recurring_transactions', ['account_id', 'user_id'], 'accounts', ['id', 'user_id']),
            $restrict('recurring_category_owner_type_fk', 'recurring_transactions', ['category_id', 'user_id', 'transaction_type'], 'categories', ['id', 'user_id', 'category_type']),
            $restrict('transactions_user_id_foreign', 'transactions', ['user_id'], 'users', ['id']),
            $restrict('transactions_account_owner_fk', 'transactions', ['account_id', 'user_id'], 'accounts', ['id', 'user_id']),
            $restrict('transactions_category_owner_type_fk', 'transactions', ['category_id', 'user_id', 'transaction_type'], 'categories', ['id', 'user_id', 'category_type']),
            $restrict('transactions_recurring_owner_type_fk', 'transactions', ['recurring_transaction_id', 'user_id', 'transaction_type'], 'recurring_transactions', ['id', 'user_id', 'transaction_type']),
            $restrict('transfers_user_id_foreign', 'transfers', ['user_id'], 'users', ['id']),
            $restrict('transfers_source_owner_fk', 'transfers', ['source_account_id', 'user_id'], 'accounts', ['id', 'user_id']),
            $restrict('transfers_destination_owner_fk', 'transfers', ['destination_account_id', 'user_id'], 'accounts', ['id', 'user_id']),
            $restrict('budgets_user_id_foreign', 'budgets', ['user_id'], 'users', ['id']),
            $restrict('budgets_category_owner_fk', 'budgets', ['category_id', 'user_id'], 'categories', ['id', 'user_id']),
            $restrict('budget_notification_states_user_fk', 'budget_notification_states', ['user_id'], 'users', ['id']),
            [
                'constraint_name' => 'budget_notification_states_budget_owner_fk',
                'table' => 'budget_notification_states',
                'columns' => ['budget_id', 'user_id'],
                'referenced_schema' => $schema,
                'referenced_table' => 'budgets',
                'referenced_columns' => ['id', 'user_id'],
                'on_delete' => 'CASCADE',
                'on_update' => 'RESTRICT',
            ],
            [
                'constraint_name' => 'sessions_user_id_foreign',
                'table' => 'sessions',
                'columns' => ['user_id'],
                'referenced_schema' => $schema,
                'referenced_table' => 'users',
                'referenced_columns' => ['id'],
                'on_delete' => 'CASCADE',
                'on_update' => 'RESTRICT',
            ],
            [
                'constraint_name' => 'password_reset_tokens_email_user_fk',
                'table' => 'password_reset_tokens',
                'columns' => ['email'],
                'referenced_schema' => $schema,
                'referenced_table' => 'users',
                'referenced_columns' => ['email'],
                'on_delete' => 'CASCADE',
                'on_update' => 'CASCADE',
            ],
        ];
    }

    /**
     * @return array<int, array{constraint_name: string, table: string, columns: array<int, string>, referenced_schema: string, referenced_table: string, referenced_columns: array<int, string>, on_delete: string, on_update: string}>
     */
    private static function readForeignKeys(PDO $pdo, string $schema): array
    {
        $statement = $pdo->prepare(
            'SELECT kcu.TABLE_NAME AS source_table, kcu.CONSTRAINT_NAME AS constraint_name, '
            .'kcu.COLUMN_NAME AS source_column, kcu.REFERENCED_TABLE_SCHEMA AS referenced_schema, '
            .'kcu.REFERENCED_TABLE_NAME AS referenced_table, kcu.REFERENCED_COLUMN_NAME AS referenced_column, '
            .'kcu.ORDINAL_POSITION AS ordinal_position, rc.DELETE_RULE AS delete_rule, rc.UPDATE_RULE AS update_rule '
            .'FROM information_schema.KEY_COLUMN_USAGE AS kcu '
            .'INNER JOIN information_schema.REFERENTIAL_CONSTRAINTS AS rc '
            .'ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA '
            .'AND rc.TABLE_NAME = kcu.TABLE_NAME '
            .'AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME '
            .'WHERE kcu.CONSTRAINT_SCHEMA = ? AND kcu.REFERENCED_TABLE_NAME IS NOT NULL '
            .'ORDER BY kcu.TABLE_NAME, kcu.CONSTRAINT_NAME, kcu.ORDINAL_POSITION',
        );
        $statement->execute([$schema]);
        $constraints = [];

        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $key = $row['source_table'].'|'.$row['constraint_name'];
            $constraints[$key] ??= [
                'constraint_name' => (string) $row['constraint_name'],
                'table' => (string) $row['source_table'],
                'columns' => [],
                'referenced_schema' => (string) $row['referenced_schema'],
                'referenced_table' => (string) $row['referenced_table'],
                'referenced_columns' => [],
                'on_delete' => strtoupper((string) $row['delete_rule']),
                'on_update' => strtoupper((string) $row['update_rule']),
            ];
            $constraints[$key]['columns'][] = (string) $row['source_column'];
            $constraints[$key]['referenced_columns'][] = (string) $row['referenced_column'];
        }

        return array_values($constraints);
    }

    /**
     * @param  array<int, array<string, mixed>>  $definitions
     * @return array<string, array{count: int, definition: array<string, mixed>}>
     */
    private static function countForeignKeyDefinitions(array $definitions): array
    {
        $counts = [];

        foreach ($definitions as $definition) {
            $normalized = [
                'constraint_name' => (string) $definition['constraint_name'],
                'table' => (string) $definition['table'],
                'columns' => array_values($definition['columns']),
                'referenced_schema' => (string) $definition['referenced_schema'],
                'referenced_table' => (string) $definition['referenced_table'],
                'referenced_columns' => array_values($definition['referenced_columns']),
                'on_delete' => self::normalizeReferentialAction((string) $definition['on_delete']),
                'on_update' => self::normalizeReferentialAction((string) $definition['on_update']),
            ];
            $signature = json_encode($normalized, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            $counts[$signature] ??= ['count' => 0, 'definition' => $normalized];
            $counts[$signature]['count']++;
        }

        return $counts;
    }

    private static function normalizeReferentialAction(string $action): string
    {
        $normalizedAction = strtoupper($action);

        return $normalizedAction === 'NO ACTION' ? 'RESTRICT' : $normalizedAction;
    }

    public static function assertNoUnexpectedSchemaObjects(PDO $pdo): void
    {
        $tables = $pdo->query(
            'SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()',
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($tables as $table) {
            if ($table['TABLE_TYPE'] !== 'BASE TABLE' || $table['TABLE_NAME'] !== 'migrations') {
                throw new RuntimeException('The DDL test database contains an unexpected residual table or view after migrate:reset.');
            }
        }

        if ($tables !== []) {
            $migrationRows = (int) $pdo->query('SELECT COUNT(*) FROM `migrations`')->fetchColumn();

            if ($migrationRows !== 0) {
                throw new RuntimeException('The DDL test migration repository was not empty after migrate:reset.');
            }
        }

        $schema = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

        foreach (['TRIGGERS', 'ROUTINES', 'EVENTS'] as $objectType) {
            $column = match ($objectType) {
                'TRIGGERS' => 'TRIGGER_SCHEMA',
                'ROUTINES' => 'ROUTINE_SCHEMA',
                'EVENTS' => 'EVENT_SCHEMA',
            };

            $statement = $pdo->prepare("SELECT COUNT(*) FROM information_schema.{$objectType} WHERE {$column} = ?");
            $statement->execute([$schema]);

            if ((int) $statement->fetchColumn() !== 0) {
                throw new RuntimeException('The DDL test database contains unexpected residual schema objects after migrate:reset.');
            }
        }

        $externalReferences = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE '
            .'WHERE REFERENCED_TABLE_SCHEMA = ? AND CONSTRAINT_SCHEMA <> ?',
        );
        $externalReferences->execute([$schema, $schema]);

        if ((int) $externalReferences->fetchColumn() !== 0) {
            throw new RuntimeException('The DDL test database has foreign keys from outside its isolated schema.');
        }

        self::assertNoForeignKeys($pdo);
    }
}

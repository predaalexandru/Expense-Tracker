<?php

namespace Tests\Unit\Support;

use PHPUnit\Framework\TestCase;
use Tests\Support\MySqlTestEnvironment;

class MySqlTestEnvironmentTest extends TestCase
{
    public function test_detects_missing_foreign_keys(): void
    {
        $expected = MySqlTestEnvironment::expectedForeignKeys('expense_tracker_mysql8_ddl_test');
        $actual = array_values(array_filter(
            $expected,
            static fn (array $foreignKey): bool => ! (
                $foreignKey['table'] === 'transactions'
                && $foreignKey['columns'] === ['account_id', 'user_id']
            ),
        ));

        $differences = MySqlTestEnvironment::compareForeignKeys($expected, $actual);

        $this->assertSame([$expected[7]], $differences['missing']);
        $this->assertSame([], $differences['unexpected']);
    }

    public function test_detects_additional_foreign_keys(): void
    {
        $expected = MySqlTestEnvironment::expectedForeignKeys('expense_tracker_mysql8_ddl_test');
        $actual = $expected;
        $actual[] = [
            'constraint_name' => 'unexpected_table_user_id_foreign',
            'table' => 'unexpected_table',
            'columns' => ['user_id'],
            'referenced_schema' => 'expense_tracker_mysql8_ddl_test',
            'referenced_table' => 'users',
            'referenced_columns' => ['id'],
            'on_delete' => 'RESTRICT',
            'on_update' => 'RESTRICT',
        ];

        $differences = MySqlTestEnvironment::compareForeignKeys($expected, $actual);

        $this->assertSame([], $differences['missing']);
        $this->assertSame([$actual[array_key_last($actual)]], $differences['unexpected']);
    }

    public function test_detects_foreign_keys_with_different_referential_actions(): void
    {
        $expected = MySqlTestEnvironment::expectedForeignKeys('expense_tracker_mysql8_ddl_test');
        $actual = $expected;
        $actual[0]['on_delete'] = 'CASCADE';

        $differences = MySqlTestEnvironment::compareForeignKeys($expected, $actual);

        $this->assertSame([$expected[0]], $differences['missing']);
        $this->assertSame([$actual[0]], $differences['unexpected']);
    }

    public function test_treats_no_action_as_the_mysql_restrict_equivalent(): void
    {
        $expected = MySqlTestEnvironment::expectedForeignKeys('expense_tracker_mysql8_ddl_test');
        $actual = $expected;
        $actual[0]['on_update'] = 'NO ACTION';

        $differences = MySqlTestEnvironment::compareForeignKeys($expected, $actual);

        $this->assertSame([], $differences['missing']);
        $this->assertSame([], $differences['unexpected']);
    }

    public function test_detects_a_foreign_key_with_the_wrong_constraint_name(): void
    {
        $expected = MySqlTestEnvironment::expectedForeignKeys('expense_tracker_mysql8_ddl_test');
        $actual = $expected;
        $actual[0]['constraint_name'] = 'incorrect_accounts_user_fk';

        $differences = MySqlTestEnvironment::compareForeignKeys($expected, $actual);

        $this->assertSame([$expected[0]], $differences['missing']);
        $this->assertSame([$actual[0]], $differences['unexpected']);
    }
}

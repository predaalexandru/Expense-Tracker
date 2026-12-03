<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class MySqlAccountTypeCheckTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('This SQL constraint is verified only on MySQL 8.');
        }

        $server = DB::selectOne('SELECT VERSION() AS version, DATABASE() AS database_name');
        $version = (string) $server->version;

        if (str_contains(mb_strtolower($version), 'mariadb') || version_compare($version, '8.0.16', '<')) {
            throw new RuntimeException('The MySQL integration suite requires MySQL 8.0.16 or later.');
        }

        if ($server->database_name !== 'expense_tracker_mysql8_test') {
            throw new RuntimeException('The MySQL integration suite refuses to use a database other than expense_tracker_mysql8_test.');
        }
    }

    public function test_mysql_accepts_each_exact_account_type_value(): void
    {
        $userId = DB::table('users')->insertGetId([
            'name' => 'MySQL check test',
            'email' => 'mysql-check@example.test',
            'password' => bcrypt('test-password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (['cash', 'bank', 'savings', 'credit_card', 'other'] as $index => $accountType) {
            DB::table('accounts')->insert([
                'user_id' => $userId,
                'name' => "Valid {$index}",
                'account_type' => $accountType,
                'currency' => 'RON',
                'opening_balance' => '0.0000',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->assertSame(5, DB::table('accounts')->where('user_id', $userId)->count());
    }

    public function test_authentication_and_financial_tables_use_innodb(): void
    {
        $tableNames = [
            'users',
            'sessions',
            'password_reset_tokens',
            'notifications',
            'accounts',
            'categories',
            'recurring_transactions',
            'transactions',
            'transfers',
            'budgets',
            'budget_notification_states',
        ];

        $enginesByTable = DB::table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->whereIn('TABLE_NAME', $tableNames)
            ->pluck('ENGINE', 'TABLE_NAME');

        $this->assertCount(count($tableNames), $enginesByTable);
        $this->assertSame([], $enginesByTable->filter(fn (string $engine): bool => $engine !== 'InnoDB')->all());
    }

    #[DataProvider('invalidAccountTypes')]
    public function test_mysql_rejects_case_variants_and_unknown_account_types(string $accountType): void
    {
        $userId = DB::table('users')->insertGetId([
            'name' => 'MySQL check test',
            'email' => 'mysql-check-'.strtolower(str_replace(['_', ' '], '-', $accountType)).'@example.test',
            'password' => bcrypt('test-password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        DB::table('accounts')->insert([
            'user_id' => $userId,
            'name' => 'Invalid type',
            'account_type' => $accountType,
            'currency' => 'RON',
            'opening_balance' => '0.0000',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** @return array<string, array{string}> */
    public static function invalidAccountTypes(): array
    {
        return [
            'uppercase cash' => ['CASH'],
            'uppercase bank' => ['BANK'],
            'mixed case savings' => ['Savings'],
            'mixed case credit card' => ['Credit_Card'],
            'uppercase other' => ['OTHER'],
            'unknown value' => ['investment'],
        ];
    }
}

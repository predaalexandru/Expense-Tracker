<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $isMariaDb = $this->assertSupportedDatabaseVersion();
        $this->assertExistingAccountTypesAreValid();
        $dropClause = $isMariaDb ? 'DROP CONSTRAINT' : 'DROP CHECK';

        DB::statement("ALTER TABLE accounts {$dropClause} accounts_account_type_check, ADD CONSTRAINT accounts_account_type_check CHECK (CAST(account_type AS BINARY) IN (CAST('cash' AS BINARY), CAST('bank' AS BINARY), CAST('savings' AS BINARY), CAST('credit_card' AS BINARY), CAST('other' AS BINARY)))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $isMariaDb = $this->assertSupportedDatabaseVersion();
        $dropClause = $isMariaDb ? 'DROP CONSTRAINT' : 'DROP CHECK';

        DB::statement("ALTER TABLE accounts {$dropClause} accounts_account_type_check, ADD CONSTRAINT accounts_account_type_check CHECK (account_type IN ('cash', 'bank', 'savings', 'credit_card', 'other'))");
    }

    private function assertSupportedDatabaseVersion(): bool
    {
        $serverVersion = (string) DB::scalar('SELECT VERSION()');

        if (str_contains(mb_strtolower($serverVersion), 'mariadb')) {
            preg_match('/^(\d+)\.(\d+)\.(\d+)/', $serverVersion, $mariaDbVersionParts);
            $mariaDbVersion = isset($mariaDbVersionParts[0]) ? $mariaDbVersionParts[0] : '0.0.0';

            if (version_compare($mariaDbVersion, '10.2.1', '<')) {
                throw new RuntimeException('This migration requires MariaDB 10.2.1 or later to enforce CHECK constraints.');
            }

            return true;
        }

        if (! preg_match('/^(\d+)\.(\d+)\.(\d+)/', $serverVersion, $versionParts)) {
            throw new RuntimeException('Unable to determine the MySQL server version for the account type constraint.');
        }

        $version = implode('.', array_slice($versionParts, 1, 3));

        if (version_compare($version, '8.0.16', '<')) {
            throw new RuntimeException('This migration requires MySQL 8.0.16 or later to enforce CHECK constraints.');
        }

        return false;
    }

    private function assertExistingAccountTypesAreValid(): void
    {
        $invalidCount = DB::table('accounts')
            ->whereRaw("CAST(account_type AS BINARY) NOT IN (CAST('cash' AS BINARY), CAST('bank' AS BINARY), CAST('savings' AS BINARY), CAST('credit_card' AS BINARY), CAST('other' AS BINARY))")
            ->count();

        if ($invalidCount > 0) {
            throw new RuntimeException('The accounts table contains account_type values that must be corrected before applying the case-sensitive constraint.');
        }
    }
};

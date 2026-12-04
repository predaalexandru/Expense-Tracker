<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use App\Support\UserDeletionService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MySqlAccountCurrencyConcurrencyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_transaction_creation_rechecks_amount_precision_after_account_currency_changes(): void
    {
        $this->assertCreationRejectsStaleAmount('stale-transaction', 'transactions');
    }

    public function test_transfer_creation_rechecks_amount_precision_after_account_currency_changes(): void
    {
        $this->assertCreationRejectsStaleAmount('stale-transfer', 'transfers', hasSecondaryAccount: true);
    }

    public function test_recurring_rule_creation_rechecks_amount_precision_after_account_currency_changes(): void
    {
        $this->assertCreationRejectsStaleAmount('stale-recurring', 'recurring_transactions');
    }

    public function test_account_update_waits_for_a_locked_transaction_create_then_refuses_financial_changes(): void
    {
        $this->assertIsolatedMySql8();
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['currency' => 'RON']);
        $this->commitSetupTransaction();
        $testDirectory = $this->createTestDirectory();
        $readyPath = $testDirectory.DIRECTORY_SEPARATOR.'creator.ready';
        $releasePath = $testDirectory.DIRECTORY_SEPARATOR.'creator.release';
        $startedPath = $testDirectory.DIRECTORY_SEPARATOR.'updater.started';
        $creator = $this->startWorker('create-transaction-hold', $user, $account, null, $readyPath, $releasePath);
        $updater = null;

        try {
            $this->waitForFile($readyPath, $creator);
            $updater = $this->startWorker('update-account', $user, $account, null, '', '', $startedPath);
            $this->waitForFile($startedPath, $updater);
            file_put_contents($releasePath, 'go', LOCK_EX);

            $creator->wait();
            $updater->wait();

            $this->assertTrue($creator->isSuccessful(), $creator->getErrorOutput());
            $this->assertTrue($updater->isSuccessful(), $updater->getErrorOutput());
            $this->assertSame('created', trim($creator->getOutput()));
            $this->assertSame('blocked', trim($updater->getOutput()));
            $this->assertDatabaseHas('transactions', ['user_id' => $user->id, 'account_id' => $account->id, 'amount' => '10.2500']);
            $this->assertDatabaseHas('accounts', [
                'id' => $account->id,
                'currency' => 'RON',
                'opening_balance' => '0.0000',
            ]);
        } finally {
            file_put_contents($releasePath, 'go', LOCK_EX);

            foreach ([$creator, $updater] as $worker) {
                if ($worker instanceof Process && $worker->isRunning()) {
                    $worker->stop(1);
                }
            }

            app(UserDeletionService::class)->delete($user);
            $this->removeTestDirectory($testDirectory);
        }
    }

    public function test_transaction_and_transfer_updates_recheck_currency_after_account_reassignment(): void
    {
        $this->assertIsolatedMySql8();
        $user = User::factory()->create();
        $transactionSource = Account::factory()->for($user)->create(['currency' => 'RON']);
        $transactionTarget = Account::factory()->for($user)->create(['currency' => 'RON']);
        $transaction = $user->transactions()->create([
            'account_id' => $transactionSource->id,
            'category_id' => null,
            'transaction_type' => 'expense',
            'amount' => '10.0000',
            'transaction_date' => '2026-01-01',
            'description' => 'Original transaction',
        ]);

        $transferSource = Account::factory()->for($user)->create(['currency' => 'RON']);
        $transferTarget = Account::factory()->for($user)->create(['currency' => 'RON']);
        $transferDestination = Account::factory()->for($user)->create(['currency' => 'RON']);
        $transfer = $user->transfers()->create([
            'source_account_id' => $transferSource->id,
            'destination_account_id' => $transferDestination->id,
            'source_amount' => '10.0000',
            'destination_amount' => '10.0000',
            'exchange_rate' => '1.0000000000',
            'transfer_date' => '2026-01-01',
            'description' => 'Original transfer',
        ]);

        $this->commitSetupTransaction();
        $testDirectory = $this->createTestDirectory();

        try {
            $scenarios = [
                ['stale-transaction-update', $transactionTarget, null, $transaction->id],
                ['stale-transfer-update', $transferTarget, $transferDestination, $transfer->id],
            ];

            foreach ($scenarios as [$mode, $targetAccount, $secondaryAccount, $recordId]) {
                $readyPath = $testDirectory.DIRECTORY_SEPARATOR.$mode.'.ready';
                $releasePath = $testDirectory.DIRECTORY_SEPARATOR.$mode.'.release';
                $worker = $this->startWorker($mode, $user, $targetAccount, $secondaryAccount, $readyPath, $releasePath, recordId: $recordId);

                try {
                    $this->waitForFile($readyPath, $worker);

                    $this->actingAs($user)->put(route('accounts.update', $targetAccount), [
                        'name' => $targetAccount->name,
                        'account_type' => $targetAccount->account_type->value,
                        'currency' => 'JPY',
                        'opening_balance' => '1000',
                    ])->assertRedirect(route('accounts.show', $targetAccount));

                    file_put_contents($releasePath, 'go', LOCK_EX);
                    $worker->wait();

                    $this->assertTrue($worker->isSuccessful(), $worker->getErrorOutput());
                    $this->assertSame('rejected', trim($worker->getOutput()));

                    if ($mode === 'stale-transaction-update') {
                        $this->assertDatabaseHas('transactions', [
                            'id' => $transaction->id,
                            'account_id' => $transactionSource->id,
                            'amount' => '10.0000',
                        ]);
                    } else {
                        $this->assertDatabaseHas('transfers', [
                            'id' => $transfer->id,
                            'source_account_id' => $transferSource->id,
                            'destination_account_id' => $transferDestination->id,
                            'source_amount' => '10.0000',
                        ]);
                    }

                    $this->assertDatabaseHas('accounts', ['id' => $targetAccount->id, 'currency' => 'JPY']);
                } finally {
                    file_put_contents($releasePath, 'go', LOCK_EX);

                    if ($worker->isRunning()) {
                        $worker->stop(1);
                    }
                }
            }
        } finally {
            app(UserDeletionService::class)->delete($user);
            $this->removeTestDirectory($testDirectory);
        }
    }

    public function test_concurrent_opposing_transfer_requests_both_complete_successfully(): void
    {
        $this->assertIsolatedMySql8();
        $user = User::factory()->create();
        $firstAccount = Account::factory()->for($user)->create(['currency' => 'RON']);
        $secondAccount = Account::factory()->for($user)->create(['currency' => 'RON']);
        $this->commitSetupTransaction();
        $testDirectory = $this->createTestDirectory();
        $releasePath = $testDirectory.DIRECTORY_SEPARATOR.'release';
        $workers = [];

        try {
            foreach ([[$firstAccount, $secondAccount], [$secondAccount, $firstAccount]] as $index => [$source, $destination]) {
                $readyPath = $testDirectory.DIRECTORY_SEPARATOR.'transfer-'.$index.'.ready';
                $workers[] = $this->startWorker('transfer-create', $user, $source, $destination, $readyPath, $releasePath);
            }

            foreach ($workers as $index => $worker) {
                $this->waitForFile($testDirectory.DIRECTORY_SEPARATOR.'transfer-'.$index.'.ready', $worker);
            }

            file_put_contents($releasePath, 'go', LOCK_EX);

            foreach ($workers as $worker) {
                $worker->wait();
                $this->assertTrue($worker->isSuccessful(), $worker->getErrorOutput());
                $this->assertSame('created', trim($worker->getOutput()));
            }

            $this->assertDatabaseHas('transfers', [
                'user_id' => $user->id,
                'source_account_id' => $firstAccount->id,
                'destination_account_id' => $secondAccount->id,
            ]);
            $this->assertDatabaseHas('transfers', [
                'user_id' => $user->id,
                'source_account_id' => $secondAccount->id,
                'destination_account_id' => $firstAccount->id,
            ]);
        } finally {
            file_put_contents($releasePath, 'go', LOCK_EX);

            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop(1);
                }
            }

            app(UserDeletionService::class)->delete($user);
            $this->removeTestDirectory($testDirectory);
        }
    }

    private function assertIsolatedMySql8(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Currency and account row locking requires the isolated MySQL 8 suite.');
        }

        $server = DB::selectOne('SELECT VERSION() AS version, DATABASE() AS database_name, @@default_storage_engine AS storage_engine');

        if ($server->database_name !== 'expense_tracker_mysql8_test'
            || str_contains(mb_strtolower((string) $server->version), 'mariadb')
            || version_compare((string) $server->version, '8.0.16', '<')
            || strtoupper((string) $server->storage_engine) !== 'INNODB') {
            throw new RuntimeException('The account currency race tests require the guarded MySQL 8 InnoDB test database.');
        }
    }

    private function commitSetupTransaction(): void
    {
        if (DB::transactionLevel() > 0) {
            DB::commit();
        }
    }

    private function assertCreationRejectsStaleAmount(string $mode, string $table, bool $hasSecondaryAccount = false): void
    {
        $this->assertIsolatedMySql8();
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['currency' => 'RON']);
        $secondaryAccount = $hasSecondaryAccount
            ? Account::factory()->for($user)->create(['currency' => 'RON'])
            : null;

        $this->commitSetupTransaction();
        $testDirectory = $this->createTestDirectory();
        $readyPath = $testDirectory.DIRECTORY_SEPARATOR.$mode.'.ready';
        $releasePath = $testDirectory.DIRECTORY_SEPARATOR.$mode.'.release';
        $worker = $this->startWorker($mode, $user, $account, $secondaryAccount, $readyPath, $releasePath);

        try {
            $this->waitForFile($readyPath, $worker);

            $this->actingAs($user)->put(route('accounts.update', $account), [
                'name' => $account->name,
                'account_type' => $account->account_type->value,
                'currency' => 'JPY',
                'opening_balance' => '1000',
            ])->assertRedirect(route('accounts.show', $account));

            file_put_contents($releasePath, 'go', LOCK_EX);
            $worker->wait();

            $this->assertTrue($worker->isSuccessful(), $worker->getErrorOutput());
            $this->assertSame('rejected', trim($worker->getOutput()));
            $activityQuery = DB::table($table);

            if ($table === 'transfers') {
                $activityQuery->where(fn ($query) => $query->where('source_account_id', $account->id)
                    ->orWhere('destination_account_id', $account->id));
            } else {
                $activityQuery->where('account_id', $account->id);
            }

            $this->assertSame(0, $activityQuery->count());
            $this->assertDatabaseHas('accounts', ['id' => $account->id, 'currency' => 'JPY']);
        } finally {
            file_put_contents($releasePath, 'go', LOCK_EX);

            if ($worker->isRunning()) {
                $worker->stop(1);
            }

            app(UserDeletionService::class)->delete($user);
            $this->removeTestDirectory($testDirectory);
        }
    }

    private function createTestDirectory(): string
    {
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'expense-tracker-currency-'.Str::uuid();

        if (! mkdir($directory, 0700) && ! is_dir($directory)) {
            throw new RuntimeException('Unable to create the account currency concurrency test directory.');
        }

        return $directory;
    }

    private function startWorker(
        string $mode,
        User $user,
        Account $account,
        ?Account $secondaryAccount,
        string $readyPath,
        string $releasePath,
        string $startedPath = '',
        int $recordId = 0,
    ): Process {
        $worker = new Process([
            PHP_BINARY,
            base_path('tests/Support/run-account-currency-race-process.php'),
            $mode,
            (string) $user->id,
            (string) $account->id,
            (string) ($secondaryAccount?->id ?? 0),
            $readyPath,
            $releasePath,
            $startedPath,
            (string) $recordId,
        ], base_path());
        $worker->setTimeout(40);
        $worker->start();

        return $worker;
    }

    private function waitForFile(string $path, Process $worker): void
    {
        $deadline = microtime(true) + 20;

        while (! is_file($path)) {
            if ($worker->isTerminated()) {
                throw new RuntimeException(sprintf(
                    "Concurrency worker exited before creating its barrier. Exit code: %s\nstdout:\n%s\nstderr:\n%s",
                    var_export($worker->getExitCode(), true),
                    $worker->getOutput(),
                    $worker->getErrorOutput(),
                ));
            }

            if (microtime(true) >= $deadline) {
                throw new RuntimeException('Timed out waiting for an account currency concurrency barrier.');
            }

            usleep(10000);
        }
    }

    private function removeTestDirectory(string $directory): void
    {
        foreach (glob($directory.DIRECTORY_SEPARATOR.'*') ?: [] as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        if (is_dir($directory)) {
            rmdir($directory);
        }
    }
}

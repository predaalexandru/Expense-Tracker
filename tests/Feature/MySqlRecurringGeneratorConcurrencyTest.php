<?php

namespace Tests\Feature;

use App\Enums\RecurrenceFrequency;
use App\Models\Account;
use App\Models\RecurringTransaction;
use App\Models\User;
use App\Support\UserDeletionService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MySqlRecurringGeneratorConcurrencyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_two_processes_generate_one_occurrence_once_on_innodb(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Concurrent row locking requires the isolated MySQL 8 suite.');
        }

        $server = DB::selectOne('SELECT VERSION() AS version, DATABASE() AS database_name, @@default_storage_engine AS storage_engine');

        if ($server->database_name !== 'expense_tracker_mysql8_test'
            || str_contains(mb_strtolower((string) $server->version), 'mariadb')
            || version_compare((string) $server->version, '8.0.16', '<')
            || strtoupper((string) $server->storage_engine) !== 'INNODB') {
            throw new RuntimeException('The concurrent generator test requires the guarded MySQL 8 InnoDB test database.');
        }

        $user = User::factory()->create(['timezone' => 'Europe/Bucharest']);
        $account = Account::factory()->for($user)->create();
        $localDate = now($user->timezone)->toDateString();
        RecurringTransaction::factory()->for($user)->create([
            'account_id' => $account->id,
            'category_id' => null,
            'frequency' => RecurrenceFrequency::Daily,
            'start_date' => $localDate,
            'end_date' => $localDate,
            'next_execution_date' => $localDate,
        ]);

        if (DB::transactionLevel() > 0) {
            DB::commit();
        }

        $testDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'expense-tracker-mysql8-'.Str::uuid();
        $readyPaths = [$testDirectory.DIRECTORY_SEPARATOR.'worker-1.ready', $testDirectory.DIRECTORY_SEPARATOR.'worker-2.ready'];
        $releasePath = $testDirectory.DIRECTORY_SEPARATOR.'release';
        $workers = [];

        if (! mkdir($testDirectory, 0700) && ! is_dir($testDirectory)) {
            throw new RuntimeException('Unable to create the temporary concurrency-test directory.');
        }

        try {
            $workerScript = base_path('tests/Support/run-recurring-generator-process.php');

            foreach ($readyPaths as $readyPath) {
                $worker = new Process([PHP_BINARY, $workerScript, (string) $user->id, $readyPath, $releasePath], base_path());
                $worker->setTimeout(35);
                $worker->start();
                $workers[] = $worker;
            }

            $readyDeadline = microtime(true) + 15;

            while (! is_file($readyPaths[0]) || ! is_file($readyPaths[1])) {
                foreach ($workers as $index => $worker) {
                    if (! is_file($readyPaths[$index]) && $worker->isTerminated()) {
                        throw new RuntimeException(sprintf(
                            "Worker %d exited before creating its ready marker. Exit code: %s\nstdout:\n%s\nstderr:\n%s",
                            $index,
                            var_export($worker->getExitCode(), true),
                            $worker->getOutput(),
                            $worker->getErrorOutput(),
                        ));
                    }
                }

                if (microtime(true) >= $readyDeadline) {
                    break;
                }

                usleep(10000);
            }

            $this->assertFileExists($readyPaths[0]);
            $this->assertFileExists($readyPaths[1]);
            file_put_contents($releasePath, 'go', LOCK_EX);

            foreach ($workers as $worker) {
                $worker->wait();
                $this->assertTrue($worker->isSuccessful(), $worker->getErrorOutput());
            }

            $generatedCounts = array_map(fn (Process $worker): int => (int) trim($worker->getOutput()), $workers);
            sort($generatedCounts);

            $this->assertSame([0, 1], $generatedCounts);
            $this->assertSame(1, DB::table('transactions')->where('user_id', $user->id)->count());
        } finally {
            file_put_contents($releasePath, 'go', LOCK_EX);

            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop(1);
                }
            }

            if ($user->exists) {
                app(UserDeletionService::class)->delete($user);
            }

            foreach (array_merge($readyPaths, [$releasePath]) as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }

            rmdir($testDirectory);
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\UserDeletionService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MySqlUserDeletionAuthRaceTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_account_deletion_cannot_leave_a_concurrently_created_reset_token(): void
    {
        $this->assertIsolatedMySql8();

        $user = User::factory()->create();

        $workerOutputs = $this->runWorkers($user, [
            ['delete', 'database', null],
            ['reset-token', null, null],
        ]);

        $this->assertSame('user-deleted', $workerOutputs[0]);
        $this->assertContains($workerOutputs[1], ['token-created', 'owner-deleted', 'operation-aborted', 'user-missing']);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_account_deletion_serializes_a_concurrent_password_reset(): void
    {
        $this->assertIsolatedMySql8();

        $user = User::factory()->create();
        $plainToken = Password::broker(config('fortify.passwords'))->createToken($user);
        $workerOutputs = $this->runWorkers($user, [
            ['delete', 'database', null],
            ['reset-password', null, $plainToken],
        ]);

        $this->assertSame('user-deleted', $workerOutputs[0]);
        $this->assertContains($workerOutputs[1], [
            'passwords.reset',
            'passwords.token',
            'reset-aborted',
            'user-missing',
        ]);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_account_deletion_cannot_leave_a_concurrently_saved_database_session(): void
    {
        $this->assertIsolatedMySql8();
        config(['session.driver' => 'database']);

        $user = User::factory()->create();
        $sessionId = Str::random(40);
        $workerOutputs = $this->runWorkers($user, [
            ['delete', 'database', null],
            ['database-session', 'database', $sessionId],
        ]);

        $this->assertSame('user-deleted', $workerOutputs[0]);
        $this->assertContains($workerOutputs[1], ['session-created', 'owner-deleted', 'operation-aborted', 'user-missing']);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('sessions', ['id' => $sessionId]);
    }

    private function assertIsolatedMySql8(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Authentication and session races require the isolated MySQL 8 suite.');
        }

        $server = DB::selectOne('SELECT VERSION() AS version, DATABASE() AS database_name');

        if ($server->database_name !== 'expense_tracker_mysql8_test'
            || str_contains(mb_strtolower((string) $server->version), 'mariadb')
            || version_compare((string) $server->version, '8.0.16', '<')) {
            throw new RuntimeException('The account deletion race tests require the guarded MySQL 8 test database.');
        }
    }

    /**
     * @param  array<int, array{string, ?string, ?string}>  $actions
     * @return array<int, string>
     */
    private function runWorkers(User $user, array $actions): array
    {
        if (DB::transactionLevel() > 0) {
            DB::commit();
        }

        $testDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'expense-tracker-auth-race-'.Str::uuid();
        $releasePath = $testDirectory.DIRECTORY_SEPARATOR.'release';
        $readyPaths = [];
        $processes = [];

        if (! mkdir($testDirectory, 0700) && ! is_dir($testDirectory)) {
            throw new RuntimeException('Unable to create the temporary authentication race directory.');
        }

        try {
            $workerScript = base_path('tests/Support/run-account-auth-race-process.php');

            foreach ($actions as $index => [$action, $sessionDriver, $extraArgument]) {
                $readyPath = $testDirectory.DIRECTORY_SEPARATOR."worker-{$index}.ready";
                $readyPaths[] = $readyPath;
                $arguments = [PHP_BINARY, $workerScript, $action, (string) $user->id, $readyPath, $releasePath];

                $arguments[] = $sessionDriver ?? '';
                $arguments[] = $extraArgument ?? '';
                $process = new Process($arguments, base_path());
                $process->setTimeout(35);
                $process->start();
                $processes[] = $process;
            }

            $readyDeadline = microtime(true) + 15;

            while (count(array_filter($readyPaths, 'is_file')) !== count($readyPaths)) {
                foreach ($processes as $index => $process) {
                    if (! is_file($readyPaths[$index]) && $process->isTerminated()) {
                        throw new RuntimeException(sprintf(
                            "Worker %d exited before creating its ready marker. Exit code: %s\nstdout:\n%s\nstderr:\n%s",
                            $index,
                            var_export($process->getExitCode(), true),
                            $process->getOutput(),
                            $process->getErrorOutput(),
                        ));
                    }
                }

                if (microtime(true) >= $readyDeadline) {
                    break;
                }

                usleep(10000);
            }

            foreach ($readyPaths as $readyPath) {
                $this->assertFileExists($readyPath);
            }

            file_put_contents($releasePath, 'go', LOCK_EX);

            foreach ($processes as $process) {
                $process->wait();
                $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
            }

            return array_map(fn (Process $process): string => trim($process->getOutput()), $processes);
        } finally {
            file_put_contents($releasePath, 'go', LOCK_EX);

            foreach ($processes as $process) {
                if ($process->isRunning()) {
                    $process->stop(1);
                }
            }

            if ($user->exists) {
                app(UserDeletionService::class)->delete($user);
            }

            foreach ([...$readyPaths, $releasePath] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }

            rmdir($testDirectory);
        }
    }
}

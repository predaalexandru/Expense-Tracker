<?php

declare(strict_types=1);

use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use App\Support\UserDeletionService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$application = require dirname(__DIR__, 2).'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

$action = $argv[1] ?? '';
$userId = (int) ($argv[2] ?? 0);
$readyPath = $argv[3] ?? '';
$releasePath = $argv[4] ?? '';
$sessionDriver = $argv[5] ?? null;
$extraArgument = $argv[6] ?? '';
$server = DB::selectOne('SELECT VERSION() AS version, DATABASE() AS database_name');

if ($server->database_name !== 'expense_tracker_mysql8_test'
    || str_contains(mb_strtolower((string) $server->version), 'mariadb')
    || version_compare((string) $server->version, '8.0.16', '<')) {
    fwrite(STDERR, 'Account authentication race test refused a non-isolated MySQL 8 database.'.PHP_EOL);
    exit(2);
}

if ($sessionDriver !== '') {
    config(['session.driver' => $sessionDriver]);
}

$user = User::query()->find($userId);
file_put_contents($readyPath, $user === null ? 'missing' : 'ready', LOCK_EX);
$deadline = microtime(true) + 20;

while (! is_file($releasePath)) {
    if (microtime(true) >= $deadline) {
        fwrite(STDERR, 'Timed out waiting for the account authentication race barrier.'.PHP_EOL);
        exit(3);
    }

    usleep(10000);
}

if ($user === null) {
    fwrite(STDOUT, 'user-missing');
    exit(0);
}

try {
    if ($action === 'delete') {
        app(UserDeletionService::class)->delete($user);
        fwrite(STDOUT, 'user-deleted');
        exit(0);
    }

    if ($action === 'reset-token') {
        Password::broker(config('fortify.passwords'))->createToken($user);
        fwrite(STDOUT, 'token-created');
        exit(0);
    }

    if ($action === 'reset-password') {
        Http::fake([
            'api.pwnedpasswords.com/range/*' => Http::response('', 200),
        ]);

        $status = Password::broker(config('fortify.passwords'))->reset([
            'email' => $user->email,
            'token' => $extraArgument,
            'password' => 'Race-New-Password-123!',
            'password_confirmation' => 'Race-New-Password-123!',
        ], function (User $resetUser, string $password): void {
            app(ResetUserPassword::class)->reset($resetUser, [
                'password' => $password,
                'password_confirmation' => $password,
            ]);
        });

        fwrite(STDOUT, $status);
        exit(0);
    }

    if ($action === 'database-session') {
        DB::table('sessions')->insert([
            'id' => $extraArgument,
            'user_id' => $user->id,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        fwrite(STDOUT, 'session-created');
        exit(0);
    }

    fwrite(STDERR, 'Unknown account authentication race action.'.PHP_EOL);
    exit(4);
} catch (QueryException $exception) {
    if (in_array($action, ['reset-token', 'database-session'], true)
        && str_contains(mb_strtolower($exception->getMessage()), 'foreign key')) {
        fwrite(STDOUT, 'owner-deleted');
        exit(0);
    }

    if (in_array($action, ['reset-token', 'database-session'], true)
        && str_contains(mb_strtolower($exception->getMessage()), 'deadlock')) {
        fwrite(STDOUT, 'operation-aborted');
        exit(0);
    }

    fwrite(STDERR, $exception::class.': '.$exception->getMessage().PHP_EOL);
    exit(1);
} catch (ValidationException $exception) {
    if ($action === 'reset-password') {
        fwrite(STDOUT, 'reset-aborted');
        exit(0);
    }

    fwrite(STDERR, $exception::class.': '.$exception->getMessage().PHP_EOL);
    exit(1);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception::class.': '.$exception->getMessage().PHP_EOL);
    exit(1);
}

<?php

declare(strict_types=1);

use App\Support\RecurringTransactionGenerator;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$application = require dirname(__DIR__, 2).'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

$userId = (int) ($argv[1] ?? 0);
$readyPath = $argv[2] ?? '';
$releasePath = $argv[3] ?? '';
$server = DB::selectOne('SELECT VERSION() AS version, DATABASE() AS database_name');

if ($server->database_name !== 'expense_tracker_mysql8_test'
    || str_contains(mb_strtolower((string) $server->version), 'mariadb')
    || version_compare((string) $server->version, '8.0.16', '<')) {
    fwrite(STDERR, 'Recurring generator concurrency test refused a non-isolated MySQL 8 database.'.PHP_EOL);
    exit(2);
}

file_put_contents($readyPath, 'ready', LOCK_EX);
$deadline = microtime(true) + 20;

while (! is_file($releasePath)) {
    if (microtime(true) >= $deadline) {
        fwrite(STDERR, 'Timed out waiting for the concurrency test barrier.'.PHP_EOL);
        exit(3);
    }

    usleep(10000);
}

try {
    $generatedCount = app(RecurringTransactionGenerator::class)->generateForUser($userId);
    fwrite(STDOUT, (string) $generatedCount);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception::class.': '.$exception->getMessage().PHP_EOL);
    exit(1);
}

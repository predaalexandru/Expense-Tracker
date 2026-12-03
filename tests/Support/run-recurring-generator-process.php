<?php

declare(strict_types=1);

use App\Support\RecurringTransactionGenerator;
use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__, 2).'/vendor/autoload.php';
require dirname(__DIR__).'/mysql-bootstrap.php';

$application = require dirname(__DIR__, 2).'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

$userId = (int) ($argv[1] ?? 0);
$readyPath = $argv[2] ?? '';
$releasePath = $argv[3] ?? '';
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

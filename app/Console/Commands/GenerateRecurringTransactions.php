<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\RecurringTransactionGenerator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('transactions:generate-recurring')]
#[Description('Generates all due recurring transactions for every user.')]
class GenerateRecurringTransactions extends Command
{
    public function __construct(private readonly RecurringTransactionGenerator $generator)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $generatedCount = 0;
        $hasFailures = false;

        User::query()->select('id')->chunkById(200, function ($users) use (&$generatedCount, &$hasFailures): void {
            foreach ($users as $user) {
                try {
                    $generatedCount += $this->generator->generateForUser((int) $user->id);
                } catch (Throwable $exception) {
                    $hasFailures = true;
                    report($exception);
                    $this->components->error("Recurring generation failed for user [{$user->id}].");
                }
            }
        });

        $this->components->info("Generated {$generatedCount} recurring transaction(s).");

        return $hasFailures ? self::FAILURE : self::SUCCESS;
    }
}

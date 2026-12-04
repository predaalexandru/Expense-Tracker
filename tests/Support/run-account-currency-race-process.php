<?php

declare(strict_types=1);

use App\Http\Controllers\AccountController;
use App\Http\Controllers\RecurringTransactionController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransferController;
use App\Http\Requests\StoreRecurringTransactionRequest;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\StoreTransferRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Http\Requests\UpdateTransferRequest;
use App\Models\User;
use App\Support\BudgetNotificationEvaluator;
use App\Support\DecimalAmountArithmetic;
use App\Support\TransferAmountCalculator;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require dirname(__DIR__, 2).'/vendor/autoload.php';
require dirname(__DIR__).'/mysql-bootstrap.php';

$application = require dirname(__DIR__, 2).'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

$mode = $argv[1] ?? '';
$userId = (int) ($argv[2] ?? 0);
$accountId = (int) ($argv[3] ?? 0);
$secondaryAccountId = (int) ($argv[4] ?? 0);
$readyPath = $argv[5] ?? '';
$releasePath = $argv[6] ?? '';
$startedPath = $argv[7] ?? '';
$recordId = (int) ($argv[8] ?? 0);
$user = User::query()->findOrFail($userId);
Auth::login($user);

$transactionInput = [
    'account_id' => $accountId,
    'category_id' => null,
    'transaction_type' => 'expense',
    'amount' => '10.25',
    'transaction_date' => '2026-01-01',
    'description' => 'Concurrency test',
    'notes' => null,
];
$transferInput = [
    'source_account_id' => $accountId,
    'destination_account_id' => $secondaryAccountId,
    'source_amount' => '10.25',
    'exchange_rate' => '1.0000000000',
    'transfer_date' => '2026-01-01',
    'description' => 'Concurrency test',
    'notes' => null,
];
$recurringInput = [
    'account_id' => $accountId,
    'category_id' => null,
    'transaction_type' => 'expense',
    'amount' => '10.25',
    'frequency' => 'monthly',
    'interval' => '1',
    'start_date' => '2026-01-01',
    'end_date' => null,
    'description' => 'Concurrency test',
    'notes' => null,
];

try {
    if (str_starts_with($mode, 'stale-')) {
        $request = match ($mode) {
            'stale-transaction' => resolveFormRequest(StoreTransactionRequest::class, 'POST', '/transactions', $transactionInput, $user),
            'stale-transfer' => resolveFormRequest(StoreTransferRequest::class, 'POST', '/transfers', $transferInput, $user),
            'stale-recurring' => resolveFormRequest(StoreRecurringTransactionRequest::class, 'POST', '/recurring-transactions', $recurringInput, $user),
            'stale-transaction-update' => resolveFormRequest(UpdateTransactionRequest::class, 'PUT', '/transactions/'.$recordId, [
                ...$transactionInput,
                'account_id' => $accountId,
            ], $user),
            'stale-transfer-update' => resolveFormRequest(UpdateTransferRequest::class, 'PUT', '/transfers/'.$recordId, [
                ...$transferInput,
                'destination_account_id' => $secondaryAccountId,
            ], $user),
            default => throw new RuntimeException('Unknown stale validation test mode.'),
        };

        file_put_contents($readyPath, 'validated', LOCK_EX);
        waitForRelease($releasePath);

        try {
            invokeOperation($mode, $request, $recordId);
            fwrite(STDOUT, 'created');
        } catch (ValidationException $exception) {
            $amountField = in_array($mode, ['stale-transfer', 'stale-transfer-update'], true) ? 'source_amount' : 'amount';
            fwrite(STDOUT, array_key_exists($amountField, $exception->errors()) ? 'rejected' : 'unexpected-validation-error');
        }

        exit(0);
    }

    if ($mode === 'create-transaction-hold') {
        $request = resolveFormRequest(StoreTransactionRequest::class, 'POST', '/transactions', $transactionInput, $user);

        DB::transaction(function () use ($request, $user, $accountId, $readyPath, $releasePath): void {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $user->accounts()->lockForUpdate()->findOrFail($accountId);
            app(TransactionController::class)->store($request, app(BudgetNotificationEvaluator::class));
            file_put_contents($readyPath, 'created-and-locked', LOCK_EX);
            waitForRelease($releasePath);
        }, attempts: 3);

        fwrite(STDOUT, 'created');
        exit(0);
    }

    if ($mode === 'update-account') {
        $request = resolveFormRequest(UpdateAccountRequest::class, 'PUT', '/accounts/'.$accountId, [
            'name' => 'Updated concurrently',
            'account_type' => 'bank',
            'currency' => 'JPY',
            'opening_balance' => '1000',
        ], $user);

        if ($startedPath !== '') {
            file_put_contents($startedPath, 'update-started', LOCK_EX);
        }

        try {
            app(AccountController::class)->update($request, (string) $accountId, app(DecimalAmountArithmetic::class));
            fwrite(STDOUT, 'updated');
        } catch (ValidationException $exception) {
            fwrite(STDOUT, 'blocked');
        }

        exit(0);
    }

    if ($mode === 'transfer-create') {
        $request = resolveFormRequest(StoreTransferRequest::class, 'POST', '/transfers', $transferInput, $user);
        file_put_contents($readyPath, 'validated', LOCK_EX);
        waitForRelease($releasePath);
        invokeOperation($mode, $request);
        fwrite(STDOUT, 'created');
        exit(0);
    }

    fwrite(STDERR, 'Unknown account currency concurrency test mode.'.PHP_EOL);
    exit(4);
} catch (Throwable $exception) {
    if ($exception instanceof QueryException && str_contains(mb_strtolower($exception->getMessage()), 'deadlock')) {
        fwrite(STDERR, 'Deadlock detected: '.$exception->getMessage().PHP_EOL);
        exit(2);
    }

    fwrite(STDERR, $exception::class.': '.$exception->getMessage().PHP_EOL);
    exit(1);
}

function resolveFormRequest(string $requestClass, string $method, string $uri, array $input, User $user): FormRequest
{
    $request = $requestClass::create($uri, $method, $input);
    $request->setContainer(app());
    $request->setRedirector(app('redirect'));
    $request->setUserResolver(fn (): User => $user);
    $route = app(Router::class)->getRoutes()->match($request);
    $request->setRouteResolver(fn () => $route);
    $request->validateResolved();

    return $request;
}

function invokeOperation(string $mode, FormRequest $request, int $recordId = 0): void
{
    match ($mode) {
        'stale-transaction', 'stale-transaction-update' => $mode === 'stale-transaction'
            ? app(TransactionController::class)->store($request, app(BudgetNotificationEvaluator::class))
            : app(TransactionController::class)->update($request, (string) $recordId, app(BudgetNotificationEvaluator::class)),
        'stale-transfer', 'stale-transfer-update', 'transfer-create' => $mode === 'stale-transfer-update'
            ? app(TransferController::class)->update($request, (string) $recordId, app(TransferAmountCalculator::class))
            : app(TransferController::class)->store($request, app(TransferAmountCalculator::class)),
        'stale-recurring' => app(RecurringTransactionController::class)->store($request),
        default => throw new RuntimeException('Unknown account currency creator mode.'),
    };
}

function waitForRelease(string $releasePath): void
{
    $deadline = microtime(true) + 25;

    while (! is_file($releasePath)) {
        if (microtime(true) >= $deadline) {
            throw new RuntimeException('Timed out waiting for the account currency race test barrier.');
        }

        usleep(10000);
    }
}

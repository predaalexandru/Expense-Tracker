<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Http\Requests\ListTransactionsRequest;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Rules\CurrencyAmountPrecision;
use App\Support\BudgetNotificationEvaluator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(ListTransactionsRequest $request): View
    {
        Gate::authorize('viewAny', Transaction::class);
        $filters = $request->validated();

        $transactions = $request->user()->transactions()
            ->with(['account', 'category', 'recurringTransaction'])
            ->when(isset($filters['type']), fn ($query) => $query->where('transaction_type', $filters['type']))
            ->when(isset($filters['account_id']), fn ($query) => $query->where('account_id', $filters['account_id']))
            ->when(isset($filters['category_id']), fn ($query) => $query->where('category_id', $filters['category_id']))
            ->when(isset($filters['from_date']), fn ($query) => $query->where('transaction_date', '>=', $filters['from_date']))
            ->when(isset($filters['to_date']), fn ($query) => $query->where('transaction_date', '<=', $filters['to_date']))
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('transactions.index', [
            'transactions' => $transactions,
            'transactionTypes' => TransactionType::cases(),
            'accounts' => $request->user()->accounts()->orderBy('name')->get(),
            'categories' => $request->user()->categories()->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Transaction::class);

        return view('transactions.create', [
            'accounts' => $request->user()->accounts()->where('is_active', true)->orderBy('name')->get(),
            'categories' => $request->user()->categories()->orderBy('name')->get(),
            'transactionTypes' => TransactionType::cases(),
            'transaction' => null,
        ]);
    }

    public function store(StoreTransactionRequest $request, BudgetNotificationEvaluator $notifications): RedirectResponse
    {
        $transaction = DB::transaction(function () use ($request, $notifications): Transaction {
            $user = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $attributes = $request->validated();
            $account = $user->accounts()->lockForUpdate()->findOrFail($attributes['account_id']);

            if (! $account->is_active) {
                throw ValidationException::withMessages([
                    'account_id' => 'Contul selectat este dezactivat.',
                ]);
            }

            Validator::make(
                ['amount' => $attributes['amount']],
                ['amount' => [new CurrencyAmountPrecision($account->currency)]],
            )->validate();

            $budgetIds = $notifications->lockAffectedBudgets($user, [$this->snapshot($attributes)]);
            $transaction = $user->transactions()->create($attributes);
            $notifications->evaluateLockedBudgets($user, $budgetIds);

            return $transaction;
        }, attempts: 3);

        return redirect()->route('transactions.show', $transaction)->with('status', 'transaction-created');
    }

    public function show(Request $request, string $transaction): View
    {
        $transaction = $request->user()->transactions()
            ->with(['account', 'category', 'recurringTransaction'])
            ->findOrFail($transaction);
        Gate::authorize('view', $transaction);

        return view('transactions.show', compact('transaction'));
    }

    public function edit(Request $request, string $transaction): View
    {
        $transaction = $request->user()->transactions()->findOrFail($transaction);
        Gate::authorize('update', $transaction);

        return view('transactions.edit', [
            'accounts' => $request->user()->accounts()->orderBy('name')->get(),
            'categories' => $request->user()->categories()->orderBy('name')->get(),
            'transactionTypes' => TransactionType::cases(),
            'transaction' => $transaction,
        ]);
    }

    public function update(UpdateTransactionRequest $request, string $transaction, BudgetNotificationEvaluator $notifications): RedirectResponse
    {
        $transaction = $request->user()->transactions()->findOrFail($transaction);
        Gate::authorize('update', $transaction);
        DB::transaction(function () use ($request, $transaction, $notifications): void {
            $user = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $currentTransaction = $user->transactions()->whereKey($transaction->id)->firstOrFail();
            $attributes = $request->validated();
            $account = $user->accounts()->lockForUpdate()->findOrFail($attributes['account_id']);

            Validator::make(
                ['amount' => $attributes['amount']],
                ['amount' => [new CurrencyAmountPrecision($account->currency)]],
            )->validate();

            $oldSnapshot = $this->snapshot($currentTransaction->getAttributes());
            $newSnapshot = $this->snapshot(array_merge($currentTransaction->getAttributes(), $attributes));
            $budgetIds = $notifications->lockAffectedBudgets($user, [$oldSnapshot, $newSnapshot]);
            $lockedTransaction = $user->transactions()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            $lockedTransaction->update($attributes);
            $notifications->evaluateLockedBudgets($user, $budgetIds);
        }, attempts: 3);

        return redirect()->route('transactions.show', $transaction)->with('status', 'transaction-updated');
    }

    public function destroy(Request $request, string $transaction, BudgetNotificationEvaluator $notifications): RedirectResponse
    {
        $transaction = $request->user()->transactions()->findOrFail($transaction);
        Gate::authorize('delete', $transaction);
        DB::transaction(function () use ($request, $transaction, $notifications): void {
            $user = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $currentTransaction = $user->transactions()->whereKey($transaction->id)->firstOrFail();
            $snapshot = $this->snapshot($currentTransaction->getAttributes());
            $budgetIds = $notifications->lockAffectedBudgets($user, [$snapshot]);
            $lockedTransaction = $user->transactions()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            $lockedTransaction->delete();
            $notifications->evaluateLockedBudgets($user, $budgetIds);
        }, attempts: 3);

        return redirect()->route('transactions.index')->with('status', 'transaction-deleted');
    }

    /** @param array<string, mixed> $attributes
     * @return array{transaction_type: string, account_id: int, category_id: ?int, transaction_date: string}
     */
    private function snapshot(array $attributes): array
    {
        return [
            'transaction_type' => $attributes['transaction_type'] instanceof TransactionType
                ? $attributes['transaction_type']->value
                : (string) $attributes['transaction_type'],
            'account_id' => (int) $attributes['account_id'],
            'category_id' => isset($attributes['category_id']) ? (int) $attributes['category_id'] : null,
            'transaction_date' => $attributes['transaction_date'] instanceof \DateTimeInterface
                ? $attributes['transaction_date']->format('Y-m-d')
                : (string) $attributes['transaction_date'],
        ];
    }
}

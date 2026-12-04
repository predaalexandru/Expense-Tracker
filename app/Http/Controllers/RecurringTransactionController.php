<?php

namespace App\Http\Controllers;

use App\Enums\RecurrenceFrequency;
use App\Enums\TransactionType;
use App\Http\Requests\StoreRecurringTransactionRequest;
use App\Models\RecurringTransaction;
use App\Models\User;
use App\Rules\CurrencyAmountPrecision;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RecurringTransactionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', RecurringTransaction::class);

        $recurringTransactions = $request->user()->recurringTransactions()
            ->with(['account', 'category'])
            ->orderByDesc('is_active')
            ->orderBy('next_execution_date')
            ->get();

        return view('recurring-transactions.index', compact('recurringTransactions'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', RecurringTransaction::class);

        return view('recurring-transactions.create', [
            'accounts' => $request->user()->accounts()->where('is_active', true)->orderBy('name')->get(),
            'categories' => $request->user()->categories()->orderBy('name')->get(),
            'transactionTypes' => TransactionType::cases(),
            'frequencies' => RecurrenceFrequency::cases(),
        ]);
    }

    public function store(StoreRecurringTransactionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['next_execution_date'] = $data['start_date'];
        $data['is_active'] = true;
        $recurringTransaction = DB::transaction(function () use ($request, $data): RecurringTransaction {
            $user = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $account = $user->accounts()->lockForUpdate()->findOrFail($data['account_id']);

            if (! $account->is_active) {
                throw ValidationException::withMessages([
                    'account_id' => 'Contul selectat este dezactivat.',
                ]);
            }

            Validator::make(
                ['amount' => $data['amount']],
                ['amount' => [new CurrencyAmountPrecision($account->currency)]],
            )->validate();

            return $user->recurringTransactions()->create($data);
        });

        return redirect()
            ->route('recurring-transactions.show', $recurringTransaction)
            ->with('status', 'recurring-transaction-created');
    }

    public function show(Request $request, string $recurringTransaction): View
    {
        $recurringTransaction = $request->user()->recurringTransactions()
            ->with(['account', 'category'])
            ->findOrFail($recurringTransaction);
        Gate::authorize('view', $recurringTransaction);

        return view('recurring-transactions.show', compact('recurringTransaction'));
    }

    public function deactivate(Request $request, string $recurringTransaction): RedirectResponse
    {
        $recurringTransactionId = (int) $recurringTransaction;

        DB::transaction(function () use ($request, $recurringTransactionId): void {
            $user = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $recurringTransaction = $user->recurringTransactions()->lockForUpdate()->findOrFail($recurringTransactionId);
            Gate::authorize('deactivate', $recurringTransaction);
            $recurringTransaction->update(['is_active' => false]);
        });

        return redirect()
            ->route('recurring-transactions.show', $recurringTransactionId)
            ->with('status', 'recurring-transaction-deactivated');
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\AccountType;
use App\Http\Requests\StoreAccountRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Models\Account;
use App\Models\User;
use App\Support\AccountBalanceCalculator;
use App\Support\DecimalAmountArithmetic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request, AccountBalanceCalculator $balanceCalculator): View
    {
        Gate::authorize('viewAny', Account::class);

        $accounts = $request->user()->accounts()
            ->orderBy('name')
            ->orderBy('id')
            ->get();
        $balances = $balanceCalculator->calculateForAccounts($request->user(), $accounts);
        $openingBalances = [];

        foreach ($accounts as $account) {
            $openingBalances[$account->id] = $balanceCalculator->formatAmountForAccount($account, (string) $account->opening_balance);
        }

        return view('accounts.index', compact('accounts', 'balances', 'openingBalances'));
    }

    public function create(): View
    {
        Gate::authorize('create', Account::class);

        return view('accounts.create', [
            'accountTypes' => AccountType::cases(),
            'currencies' => array_keys(config('currencies.supported')),
            'account' => null,
            'hasActivity' => false,
        ]);
    }

    public function edit(Request $request, string $account, AccountBalanceCalculator $balanceCalculator): View
    {
        $account = $request->user()->accounts()->findOrFail($account);
        Gate::authorize('update', $account);

        return view('accounts.edit', [
            'account' => $account,
            'accountTypes' => AccountType::cases(),
            'currencies' => array_keys(config('currencies.supported')),
            'hasActivity' => $this->hasFinancialActivity($account),
            'openingBalance' => $balanceCalculator->formatAmountForAccount($account, (string) $account->opening_balance),
        ]);
    }

    public function store(StoreAccountRequest $request): RedirectResponse
    {
        $account = $request->user()->accounts()->create($request->validated());

        return redirect()
            ->route('accounts.show', $account)
            ->with('status', 'account-created');
    }

    public function update(
        UpdateAccountRequest $request,
        string $account,
        DecimalAmountArithmetic $arithmetic,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $account, $arithmetic): void {
            User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $account = $request->user()->accounts()->lockForUpdate()->findOrFail($account);
            Gate::authorize('update', $account);

            $attributes = $request->validated();
            $currencyChanged = $attributes['currency'] !== $account->currency;
            $openingBalanceChanged = $arithmetic->compare(
                $attributes['opening_balance'],
                (string) $account->opening_balance,
            ) !== 0;

            if (($currencyChanged || $openingBalanceChanged) && $this->hasFinancialActivity($account)) {
                $errors = [];

                if ($currencyChanged) {
                    $errors['currency'] = 'Moneda nu poate fi modificată după ce contul are activitate financiară.';
                }

                if ($openingBalanceChanged) {
                    $errors['opening_balance'] = 'Soldul inițial nu poate fi modificat după ce contul are activitate financiară.';
                }

                throw ValidationException::withMessages($errors);
            }

            $account->update($attributes);
        }, attempts: 3);

        return redirect()->route('accounts.show', $account)->with('status', 'account-updated');
    }

    public function show(Request $request, string $account, AccountBalanceCalculator $balanceCalculator): View
    {
        $account = $request->user()->accounts()->findOrFail($account);

        Gate::authorize('view', $account);
        $currentBalance = $balanceCalculator->calculateForAccount($request->user(), $account);
        $openingBalance = $balanceCalculator->formatAmountForAccount($account, (string) $account->opening_balance);

        return view('accounts.show', compact('account', 'currentBalance', 'openingBalance'));
    }

    public function reactivate(Request $request, string $account): RedirectResponse
    {
        DB::transaction(function () use ($request, $account): void {
            User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $account = $request->user()->accounts()->lockForUpdate()->findOrFail($account);
            Gate::authorize('reactivate', $account);
            $account->update(['is_active' => true]);
        }, attempts: 3);

        return redirect()->route('accounts.show', $account)->with('status', 'account-reactivated');
    }

    public function deactivate(Request $request, string $account): RedirectResponse
    {
        return DB::transaction(function () use ($request, $account): RedirectResponse {
            $account = $request->user()->accounts()->lockForUpdate()->findOrFail($account);

            Gate::authorize('deactivate', $account);

            if ($account->recurringTransactions()->where('is_active', true)->exists()) {
                return redirect()
                    ->route('accounts.show', $account)
                    ->with('error', 'Dezactivează mai întâi toate regulile recurente asociate acestui cont.');
            }

            $account->update(['is_active' => false]);

            return redirect()
                ->route('accounts.show', $account)
                ->with('status', 'account-deactivated');
        });
    }

    private function hasFinancialActivity(Account $account): bool
    {
        return $account->transactions()->exists()
            || $account->outgoingTransfers()->exists()
            || $account->incomingTransfers()->exists()
            || $account->recurringTransactions()->exists();
    }
}

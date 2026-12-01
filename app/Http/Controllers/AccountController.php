<?php

namespace App\Http\Controllers;

use App\Enums\AccountType;
use App\Http\Requests\StoreAccountRequest;
use App\Models\Account;
use App\Support\AccountBalanceCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
        ]);
    }

    public function store(StoreAccountRequest $request): RedirectResponse
    {
        $account = $request->user()->accounts()->create($request->validated());

        return redirect()
            ->route('accounts.show', $account)
            ->with('status', 'account-created');
    }

    public function show(Request $request, string $account, AccountBalanceCalculator $balanceCalculator): View
    {
        $account = $request->user()->accounts()->findOrFail($account);

        Gate::authorize('view', $account);
        $currentBalance = $balanceCalculator->calculateForAccount($request->user(), $account);
        $openingBalance = $balanceCalculator->formatAmountForAccount($account, (string) $account->opening_balance);

        return view('accounts.show', compact('account', 'currentBalance', 'openingBalance'));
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
}

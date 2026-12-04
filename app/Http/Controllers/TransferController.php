<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListTransfersRequest;
use App\Http\Requests\StoreTransferRequest;
use App\Http\Requests\UpdateTransferRequest;
use App\Models\Account;
use App\Models\Transfer;
use App\Models\User;
use App\Rules\CurrencyAmountPrecision;
use App\Support\TransferAmountCalculator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransferController extends Controller
{
    public function index(ListTransfersRequest $request): View
    {
        Gate::authorize('viewAny', Transfer::class);
        $filters = $request->validated();

        $transfers = $request->user()->transfers()
            ->with(['sourceAccount', 'destinationAccount'])
            ->when(isset($filters['account_id']), fn ($query) => $query->where(function ($accountQuery) use ($filters): void {
                $accountQuery->where('source_account_id', $filters['account_id'])
                    ->orWhere('destination_account_id', $filters['account_id']);
            }))
            ->when(isset($filters['from_date']), fn ($query) => $query->where('transfer_date', '>=', $filters['from_date']))
            ->when(isset($filters['to_date']), fn ($query) => $query->where('transfer_date', '<=', $filters['to_date']))
            ->orderByDesc('transfer_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('transfers.index', [
            'transfers' => $transfers,
            'accounts' => $request->user()->accounts()->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Transfer::class);

        return view('transfers.create', [
            'accounts' => $request->user()->accounts()->where('is_active', true)->orderBy('name')->get(),
            'transfer' => null,
        ]);
    }

    public function store(StoreTransferRequest $request, TransferAmountCalculator $calculator): RedirectResponse
    {
        $data = $request->validated();
        $transfer = DB::transaction(function () use ($request, $data, $calculator): Transfer {
            $user = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $accounts = $this->lockAccounts($user, $data['source_account_id'], $data['destination_account_id']);
            $sourceAccount = $accounts->get((int) $data['source_account_id']);
            $destinationAccount = $accounts->get((int) $data['destination_account_id']);

            if (! $sourceAccount->is_active || ! $destinationAccount->is_active) {
                throw ValidationException::withMessages([
                    'source_account_id' => 'Ambele conturi trebuie să fie active pentru a crea un transfer.',
                ]);
            }

            Validator::make(
                ['source_amount' => $data['source_amount']],
                ['source_amount' => [new CurrencyAmountPrecision($sourceAccount->currency)]],
            )->validate();

            return $user->transfers()->create($this->financialData($data, $sourceAccount, $destinationAccount, $calculator));
        });

        return redirect()->route('transfers.show', $transfer)->with('status', 'transfer-created');
    }

    public function show(Request $request, string $transfer): View
    {
        $transfer = $request->user()->transfers()
            ->with(['sourceAccount', 'destinationAccount'])
            ->findOrFail($transfer);
        Gate::authorize('view', $transfer);

        return view('transfers.show', compact('transfer'));
    }

    public function edit(Request $request, string $transfer): View
    {
        $transfer = $request->user()->transfers()
            ->with(['sourceAccount', 'destinationAccount'])
            ->findOrFail($transfer);
        Gate::authorize('update', $transfer);
        $accounts = $request->user()->accounts()
            ->where(fn ($query) => $query->where('is_active', true)
                ->orWhereIn('id', [$transfer->source_account_id, $transfer->destination_account_id]))
            ->orderBy('name')
            ->get();

        return view('transfers.edit', compact('transfer', 'accounts'));
    }

    public function update(UpdateTransferRequest $request, string $transfer, TransferAmountCalculator $calculator): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($request, $transfer, $data, $calculator): void {
            $user = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $transfer = $user->transfers()->lockForUpdate()->findOrFail($transfer);
            Gate::authorize('update', $transfer);
            $accounts = $this->lockAccounts($user, $data['source_account_id'], $data['destination_account_id']);
            $sourceAccount = $accounts->get((int) $data['source_account_id']);
            $destinationAccount = $accounts->get((int) $data['destination_account_id']);
            $previousAccountIds = [(int) $transfer->source_account_id, (int) $transfer->destination_account_id];

            if ((! $sourceAccount->is_active && ! in_array((int) $sourceAccount->id, $previousAccountIds, true))
                || (! $destinationAccount->is_active && ! in_array((int) $destinationAccount->id, $previousAccountIds, true))) {
                throw ValidationException::withMessages([
                    'source_account_id' => 'Conturile noi trebuie să fie active pentru a modifica transferul.',
                ]);
            }

            Validator::make(
                ['source_amount' => $data['source_amount']],
                ['source_amount' => [new CurrencyAmountPrecision($sourceAccount->currency)]],
            )->validate();

            $transfer->update($this->financialData($data, $sourceAccount, $destinationAccount, $calculator));
        });

        return redirect()->route('transfers.show', $transfer)->with('status', 'transfer-updated');
    }

    public function destroy(Request $request, string $transfer): RedirectResponse
    {
        $transfer = $request->user()->transfers()->findOrFail($transfer);
        Gate::authorize('delete', $transfer);
        $transfer->delete();

        return redirect()->route('transfers.index')->with('status', 'transfer-deleted');
    }

    /**
     * @return EloquentCollection<int, Account>
     */
    private function lockAccounts(User $user, int|string $sourceAccountId, int|string $destinationAccountId): EloquentCollection
    {
        $accounts = $user->accounts()
            ->whereIn('id', [$sourceAccountId, $destinationAccountId])
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($accounts->count() !== 2) {
            throw ValidationException::withMessages([
                'source_account_id' => 'Selectează două conturi proprii și diferite.',
            ]);
        }

        return $accounts;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function financialData(array $data, Account $sourceAccount, Account $destinationAccount, TransferAmountCalculator $calculator): array
    {
        if ($sourceAccount->is($destinationAccount)) {
            throw ValidationException::withMessages([
                'destination_account_id' => 'Contul sursă trebuie să fie diferit de contul destinație.',
            ]);
        }

        if ($sourceAccount->currency === $destinationAccount->currency) {
            if (! $calculator->isExactlyOne($data['exchange_rate'])) {
                throw ValidationException::withMessages([
                    'exchange_rate' => 'Pentru conturi în aceeași monedă, cursul trebuie să fie exact 1.',
                ]);
            }

            $destinationAmount = $calculator->normalizeSourceAmount($data['source_amount']);
            $exchangeRate = '1.0000000000';
        } else {
            $precision = config('currencies.supported.'.$destinationAccount->currency);

            if (! is_int($precision)) {
                throw ValidationException::withMessages([
                    'destination_account_id' => 'Moneda contului destinație nu este disponibilă în registrul monedelor.',
                ]);
            }

            $destinationAmount = $calculator->calculateDestinationAmount($data['source_amount'], $data['exchange_rate'], $precision);

            if ($destinationAmount === null || ! preg_match('/[1-9]/', $destinationAmount)) {
                throw ValidationException::withMessages([
                    'exchange_rate' => 'Cursul produce o sumă destinație nulă sau care depășește limita acceptată.',
                ]);
            }

            $exchangeRate = $calculator->normalizeExchangeRate($data['exchange_rate']);
        }

        return [
            ...$data,
            'source_amount' => $calculator->normalizeSourceAmount($data['source_amount']),
            'destination_amount' => $destinationAmount,
            'exchange_rate' => $exchangeRate,
        ];
    }
}

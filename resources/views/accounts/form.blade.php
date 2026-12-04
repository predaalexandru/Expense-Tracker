<section class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-7">
    <p class="mb-6 text-sm leading-6 text-slate-500">Alege moneda și soldul inițial. Sumele cu mai multe zecimale decât permite moneda sunt respinse.</p>

    @if ($account && $hasActivity)
        <div role="status" class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Contul are activitate financiară. Moneda și soldul inițial sunt blocate pentru a păstra istoricul și soldurile.</div>
    @endif

    <form method="POST" action="{{ $account ? route('accounts.update', $account) : route('accounts.store') }}" class="space-y-5">
        @csrf
        @if ($account)
            @method('PUT')
        @endif
        <x-auth-field label="Numele contului" name="name" :value="old('name', $account?->name)" error-bag="default" required />

        <div class="space-y-2">
            <label for="account_type" class="block text-sm font-medium text-slate-700">Tipul contului</label>
            <select id="account_type" name="account_type" required class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm shadow-slate-950/[0.02] outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                @foreach ($accountTypes as $accountType)
                    <option value="{{ $accountType->value }}" @selected(old('account_type', $account?->account_type->value) === $accountType->value)>{{ $accountType->label() }}</option>
                @endforeach
            </select>
            @error('account_type')
                <p role="alert" class="text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-2">
            <label for="currency" class="block text-sm font-medium text-slate-700">Monedă</label>
            @if ($account && $hasActivity)
                <input type="hidden" name="currency" value="{{ $account->currency }}">
                <select id="currency" disabled class="block w-full rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 text-sm text-slate-500">
                    <option selected>{{ $account->currency }}</option>
                </select>
            @else
                <select id="currency" name="currency" required class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm shadow-slate-950/[0.02] outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                    @foreach ($currencies as $currency)
                        <option value="{{ $currency }}" @selected(old('currency', $account?->currency ?? config('currencies.default')) === $currency)>{{ $currency }}</option>
                    @endforeach
                </select>
            @endif
            @error('currency')
                <p role="alert" class="text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        @if ($account && $hasActivity)
            <input type="hidden" name="opening_balance" value="{{ $openingBalance }}">
            <x-auth-field label="Sold inițial" name="opening_balance_display" :value="$openingBalance" inputmode="decimal" autocomplete="off" error-bag="default" readonly />
        @else
            <x-auth-field label="Sold inițial" name="opening_balance" :value="old('opening_balance', $openingBalance ?? '0')" inputmode="decimal" autocomplete="off" error-bag="default" required />
        @endif
        <p class="-mt-3 text-xs text-slate-500">Poți introduce un sold negativ, de exemplu pentru datoria inițială a unui card de credit.</p>
        @error('opening_balance')
            <p role="alert" class="text-sm text-rose-600">{{ $message }}</p>
        @enderror

        <div class="flex flex-wrap gap-3 pt-2">
            <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">{{ $account ? 'Salvează modificările' : 'Salvează contul' }}</button>
            <a href="{{ $account ? route('accounts.show', $account) : route('accounts.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Anulează</a>
        </div>
    </form>
</section>

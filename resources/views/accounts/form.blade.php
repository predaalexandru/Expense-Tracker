<x-ui.card class="max-w-2xl">
    <p class="mb-6 text-sm leading-6 text-slate-500">Alege moneda și soldul inițial. Sumele cu mai multe zecimale decât permite moneda sunt respinse.</p>

    @if ($account && $hasActivity)
        <x-ui.alert variant="warning" class="mb-6">Contul are activitate financiară. Moneda și soldul inițial sunt blocate pentru a păstra istoricul și soldurile.</x-ui.alert>
    @endif

    <form method="POST" action="{{ $account ? route('accounts.update', $account) : route('accounts.store') }}" class="space-y-5">
        @csrf
        @if ($account)
            @method('PUT')
        @endif

        <x-form.control label="Numele contului" name="name" :value="$account?->name" autocomplete="off" required />
        <x-form.control label="Tipul contului" name="account_type" type="select" required>
            @foreach ($accountTypes as $accountType)
                <option value="{{ $accountType->value }}" @selected(old('account_type', $account?->account_type->value) === $accountType->value)>{{ $accountType->label() }}</option>
            @endforeach
        </x-form.control>

        @if ($account && $hasActivity)
            <input type="hidden" name="currency" value="{{ $account->currency }}">
            <x-form.control label="Monedă" name="currency_display" :value="$account->currency" disabled />
        @else
            <x-form.control label="Monedă" name="currency" type="select" required>
                @foreach ($currencies as $currency)
                    <option value="{{ $currency }}" @selected(old('currency', $account?->currency ?? config('currencies.default')) === $currency)>{{ $currency }}</option>
                @endforeach
            </x-form.control>
        @endif

        @if ($account && $hasActivity)
            <input type="hidden" name="opening_balance" value="{{ $openingBalance }}">
            <x-form.control label="Sold inițial" name="opening_balance_display" :value="$openingBalance" inputmode="decimal" autocomplete="off" readonly />
        @else
            <x-form.control label="Sold inițial" name="opening_balance" :value="$openingBalance ?? '0'" inputmode="decimal" autocomplete="off" required />
        @endif
        <p class="-mt-3 text-xs text-slate-500">Poți introduce un sold negativ, de exemplu pentru datoria inițială a unui card de credit.</p>

        <div class="flex flex-wrap gap-3 pt-2">
            <x-ui.button type="submit">{{ $account ? 'Salvează modificările' : 'Salvează contul' }}</x-ui.button>
            <x-ui.button :href="$account ? route('accounts.show', $account) : route('accounts.index')" variant="secondary">Anulează</x-ui.button>
        </div>
    </form>
</x-ui.card>

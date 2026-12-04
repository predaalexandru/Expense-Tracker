<x-ui.card class="max-w-2xl">
    <p class="mb-6 text-sm leading-6 text-slate-500">Suma trebuie să respecte precizia monedei contului. Datele sunt zile calendaristice.</p>

    <form method="POST" action="{{ $transaction ? route('transactions.update', $transaction) : route('transactions.store') }}" class="space-y-5">
        @csrf
        @if ($transaction)
            @method('PUT')
        @endif

        <x-form.control label="Tip" name="transaction_type" type="select" :value="$transaction?->transaction_type->value ?? 'expense'" required>
            @foreach ($transactionTypes as $type)
                <option value="{{ $type->value }}" @selected(old('transaction_type', $transaction?->transaction_type->value ?? 'expense') === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </x-form.control>

        <x-form.control label="Cont" name="account_id" type="select" required>
            <option value="">Alege un cont</option>
            @foreach ($accounts as $account)
                <option value="{{ $account->id }}" @selected((string) old('account_id', $transaction?->account_id) === (string) $account->id)>{{ $account->name }} · {{ $account->currency }}{{ ! $account->is_active ? ' · dezactivat' : '' }}</option>
            @endforeach
        </x-form.control>

        <x-form.control label="Categorie (opțional)" name="category_id" type="select">
            <option value="">Fără categorie</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $transaction?->category_id) === (string) $category->id)>{{ $category->category_type->label() }} · {{ $category->name }}</option>
            @endforeach
        </x-form.control>

        <x-form.control label="Sumă" name="amount" :value="$transaction?->amount" inputmode="decimal" autocomplete="off" required />
        <x-form.control label="Data tranzacției" name="transaction_date" type="date" :value="$transaction?->transaction_date?->format('Y-m-d')" required />
        <x-form.control label="Descriere (opțional)" name="description" :value="$transaction?->description" />
        <x-form.control label="Note (opțional)" name="notes" type="textarea" :value="$transaction?->notes" />

        <div class="flex flex-wrap gap-3 pt-2">
            <x-ui.button type="submit">Salvează tranzacția</x-ui.button>
            <x-ui.button :href="$transaction ? route('transactions.show', $transaction) : route('transactions.index')" variant="secondary">Anulează</x-ui.button>
        </div>
    </form>
</x-ui.card>

<x-app-layout title="Adaugă o regulă recurentă">
    @if ($accounts->isEmpty())
        <section class="max-w-2xl rounded-2xl border border-amber-200 bg-amber-50 p-6">
            <h2 class="font-semibold text-amber-950">Ai nevoie de un cont activ</h2>
            <p class="mt-2 text-sm text-amber-900">Asociază fiecare regulă unui cont personal activ.</p>
            <a href="{{ route('accounts.create') }}" class="mt-4 inline-flex rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white">Adaugă un cont</a>
        </section>
    @else
        <section class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-7">
            <p class="mb-6 text-sm leading-6 text-slate-500">Suma este validată după moneda contului selectat. Datele sunt zile calendaristice; încă nu se generează tranzacții.</p>
            <form method="POST" action="{{ route('recurring-transactions.store') }}" class="space-y-5">
                @csrf
                <div class="space-y-2">
                    <label for="transaction_type" class="block text-sm font-medium text-slate-700">Tipul tranzacției</label>
                    <select id="transaction_type" name="transaction_type" required class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                        @foreach ($transactionTypes as $transactionType)
                            <option value="{{ $transactionType->value }}" @selected(old('transaction_type', 'expense') === $transactionType->value)>{{ $transactionType->label() }}</option>
                        @endforeach
                    </select>
                    @error('transaction_type')<p role="alert" class="text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="space-y-2">
                    <label for="account_id" class="block text-sm font-medium text-slate-700">Cont</label>
                    <select id="account_id" name="account_id" required class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                        <option value="">Alege un cont</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected((string) old('account_id') === (string) $account->id)>{{ $account->name }} · {{ $account->currency }}</option>
                        @endforeach
                    </select>
                    @error('account_id')<p role="alert" class="text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="space-y-2">
                    <label for="category_id" class="block text-sm font-medium text-slate-700">Categorie (opțional)</label>
                    <select id="category_id" name="category_id" class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                        <option value="">Fără categorie</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->category_type->label() }} · {{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<p role="alert" class="text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <x-auth-field label="Sumă" name="amount" :value="old('amount')" inputmode="decimal" autocomplete="off" error-bag="default" required />

                <div class="space-y-2">
                    <label for="frequency" class="block text-sm font-medium text-slate-700">Frecvență</label>
                    <select id="frequency" name="frequency" required class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                        @foreach ($frequencies as $frequency)
                            <option value="{{ $frequency->value }}" @selected(old('frequency', 'monthly') === $frequency->value)>{{ $frequency->label() }}</option>
                        @endforeach
                    </select>
                    @error('frequency')<p role="alert" class="text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <x-auth-field label="Interval" name="interval" :value="old('interval', '1')" inputmode="numeric" error-bag="default" required />
                <p class="-mt-3 text-xs text-slate-500">De exemplu, intervalul 2 înseamnă o dată la două luni dacă frecvența este lunară.</p>
                <x-auth-field label="Data de început" name="start_date" type="date" :value="old('start_date')" error-bag="default" required />
                <x-auth-field label="Data de sfârșit (opțional)" name="end_date" type="date" :value="old('end_date')" error-bag="default" />
                <x-auth-field label="Descriere (opțional)" name="description" :value="old('description')" error-bag="default" />

                <div class="space-y-2">
                    <label for="notes" class="block text-sm font-medium text-slate-700">Note (opțional)</label>
                    <textarea id="notes" name="notes" rows="3" class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">{{ old('notes') }}</textarea>
                    @error('notes')<p role="alert" class="text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="flex flex-wrap gap-3 pt-2">
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">Salvează regula</button>
                    <a href="{{ route('recurring-transactions.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Anulează</a>
                </div>
            </form>
        </section>
    @endif
</x-app-layout>

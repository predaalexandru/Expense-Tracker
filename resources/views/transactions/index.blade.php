<x-app-layout title="Tranzacții">
    @if (session('status') === 'transaction-created' || session('status') === 'transaction-updated' || session('status') === 'transaction-deleted')
        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Tranzacțiile au fost actualizate.</div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-slate-500">Venituri și cheltuieli. Sumele sunt exprimate în moneda contului.</p>
        <a href="{{ route('transactions.create') }}" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">Adaugă o tranzacție</a>
    </div>

    <form method="GET" action="{{ route('transactions.index') }}" class="mb-6 grid gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="space-y-1"><label for="filter_type" class="text-xs font-medium text-slate-600">Tip</label><select id="filter_type" name="type" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"><option value="">Toate</option>@foreach ($transactionTypes as $type)<option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>@endforeach</select></div>
        <div class="space-y-1"><label for="filter_account" class="text-xs font-medium text-slate-600">Cont</label><select id="filter_account" name="account_id" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"><option value="">Toate</option>@foreach ($accounts as $account)<option value="{{ $account->id }}" @selected((string) ($filters['account_id'] ?? '') === (string) $account->id)>{{ $account->name }}</option>@endforeach</select></div>
        <div class="space-y-1"><label for="filter_category" class="text-xs font-medium text-slate-600">Categorie</label><select id="filter_category" name="category_id" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"><option value="">Toate</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->category_type->label() }} · {{ $category->name }}</option>@endforeach</select></div>
        <div class="space-y-1"><label for="filter_from" class="text-xs font-medium text-slate-600">De la data</label><input id="filter_from" type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        <div class="space-y-1"><label for="filter_to" class="text-xs font-medium text-slate-600">Până la data</label><input id="filter_to" type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        <div class="flex gap-2 lg:col-span-5"><button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Filtrează</button><a href="{{ route('transactions.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Resetează</a></div>
    </form>

    @if ($transactions->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center"><h2 class="font-semibold text-slate-900">Nu există tranzacții pentru aceste filtre</h2><p class="mt-2 text-sm text-slate-500">Înregistrările generate automat vor fi marcate separat.</p></section>
    @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="divide-y divide-slate-100">
                @foreach ($transactions as $transaction)
                    <a href="{{ route('transactions.show', $transaction) }}" class="flex flex-wrap items-center justify-between gap-4 px-5 py-4 transition hover:bg-slate-50 sm:px-6">
                        <div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><span class="font-medium text-slate-900">{{ $transaction->description ?: $transaction->transaction_type->label() }}</span><span @class(['rounded-full px-2 py-0.5 text-xs font-medium', 'bg-indigo-50 text-indigo-700' => $transaction->isGenerated(), 'bg-slate-100 text-slate-600' => ! $transaction->isGenerated()])>{{ $transaction->isGenerated() ? 'Generată automat' : 'Manuală' }}</span></div><p class="mt-1 text-sm text-slate-500">{{ $transaction->transaction_date->format('d.m.Y') }} · {{ $transaction->account->name }} · {{ $transaction->category?->name ?? 'Fără categorie' }}</p></div>
                        <div class="text-right"><p @class(['font-semibold', 'text-emerald-700' => $transaction->transaction_type->value === 'income', 'text-slate-900' => $transaction->transaction_type->value === 'expense'])>{{ $transaction->transaction_type->value === 'income' ? '+' : '−' }}{{ $transaction->amount }} {{ $transaction->account->currency }}</p><p class="text-xs text-slate-500">{{ $transaction->transaction_type->label() }}</p></div>
                    </a>
                @endforeach
            </div>
            @if ($transactions->hasPages())<div class="border-t border-slate-100 px-5 py-4">{{ $transactions->links() }}</div>@endif
        </div>
    @endif
</x-app-layout>

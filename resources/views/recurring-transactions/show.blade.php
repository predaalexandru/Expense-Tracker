<x-app-layout title="Regulă recurentă">
    @if (session('status') === 'recurring-transaction-deactivated')
        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Regula a fost dezactivată.</div>
    @endif

    <section class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-7">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-sm text-slate-500">{{ $recurringTransaction->transaction_type->label() }} · {{ $recurringTransaction->frequency->label() }} · la fiecare {{ $recurringTransaction->interval }}</p>
                <h2 class="mt-2 text-xl font-semibold text-slate-950">{{ $recurringTransaction->description ?: 'Fără descriere' }}</h2>
            </div>
            <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $recurringTransaction->is_active, 'bg-slate-100 text-slate-600' => ! $recurringTransaction->is_active])>{{ $recurringTransaction->is_active ? 'Activă' : 'Dezactivată' }}</span>
        </div>

        <dl class="mt-6 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2">
            <div><dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Sumă</dt><dd class="mt-1 font-semibold text-slate-900">{{ $recurringTransaction->amount }} {{ $recurringTransaction->account->currency }}</dd></div>
            <div><dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Cont</dt><dd class="mt-1 text-sm text-slate-700">{{ $recurringTransaction->account->name }}</dd></div>
            <div><dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Categorie</dt><dd class="mt-1 text-sm text-slate-700">{{ $recurringTransaction->category?->name ?? 'Fără categorie' }}</dd></div>
            <div><dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Data următoare</dt><dd class="mt-1 text-sm text-slate-700">{{ $recurringTransaction->next_execution_date->format('d.m.Y') }}</dd></div>
            <div><dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Perioadă</dt><dd class="mt-1 text-sm text-slate-700">{{ $recurringTransaction->start_date->format('d.m.Y') }} – {{ $recurringTransaction->end_date?->format('d.m.Y') ?? 'fără dată de sfârșit' }}</dd></div>
            @if ($recurringTransaction->notes)<div class="sm:col-span-2"><dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Note</dt><dd class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $recurringTransaction->notes }}</dd></div>@endif
        </dl>

        <div class="mt-7 flex flex-wrap gap-3 border-t border-slate-100 pt-5">
            @if ($recurringTransaction->is_active)
                <form method="POST" action="{{ route('recurring-transactions.deactivate', $recurringTransaction) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-rose-200 px-5 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-50">Dezactivează regula</button>
                </form>
            @endif
            <a href="{{ route('recurring-transactions.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Înapoi la reguli</a>
        </div>
    </section>
</x-app-layout>

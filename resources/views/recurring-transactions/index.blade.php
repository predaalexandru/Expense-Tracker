<x-app-layout title="Tranzacții recurente">
    @if (session('status') === 'recurring-transaction-created' || session('status') === 'recurring-transaction-deactivated')
        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Regula recurentă a fost salvată.</div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-slate-500">Definește reguli calendaristice pentru venituri și cheltuieli.</p>
        <a href="{{ route('recurring-transactions.create') }}" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Adaugă o regulă</a>
    </div>

    @if ($recurringTransactions->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <h2 class="text-base font-semibold text-slate-900">Nu ai reguli recurente</h2>
            <p class="mt-2 text-sm text-slate-500">Poți defini frecvența și datele unei reguli; aparițiile nu sunt generate în această etapă.</p>
        </section>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($recurringTransactions as $recurringTransaction)
                <a href="{{ route('recurring-transactions.show', $recurringTransaction) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] transition hover:border-indigo-200 hover:shadow-md">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h2 class="truncate font-semibold text-slate-950">{{ $recurringTransaction->description ?: $recurringTransaction->transaction_type->label() }}</h2>
                            <p class="mt-1 text-sm text-slate-500">{{ $recurringTransaction->transaction_type->label() }} · {{ $recurringTransaction->frequency->label() }} · la fiecare {{ $recurringTransaction->interval }}</p>
                        </div>
                        <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $recurringTransaction->is_active, 'bg-slate-100 text-slate-600' => ! $recurringTransaction->is_active])>{{ $recurringTransaction->is_active ? 'Activă' : 'Dezactivată' }}</span>
                    </div>
                    <p class="mt-5 text-xl font-semibold tracking-tight text-slate-900">{{ $recurringTransaction->amount }} <span class="text-sm font-medium text-slate-500">{{ $recurringTransaction->account->currency }}</span></p>
                    <p class="mt-2 text-sm text-slate-500">{{ $recurringTransaction->account->name }} · următoarea dată {{ $recurringTransaction->next_execution_date->format('d.m.Y') }}</p>
                </a>
            @endforeach
        </div>
    @endif
</x-app-layout>

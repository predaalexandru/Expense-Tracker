<x-app-layout title="Transferuri">
    @if (in_array(session('status'), ['transfer-created', 'transfer-updated', 'transfer-deleted'], true))
        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Transferurile au fost actualizate.</div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-slate-500">Transferurile mută bani între conturi și nu sunt înregistrate ca venituri sau cheltuieli.</p>
        <a href="{{ route('transfers.create') }}" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">Adaugă un transfer</a>
    </div>

    <form method="GET" action="{{ route('transfers.index') }}" class="mb-6 grid gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-3">
        <div class="space-y-1"><label for="filter_account" class="text-xs font-medium text-slate-600">Cont sursă sau destinație</label><select id="filter_account" name="account_id" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"><option value="">Toate conturile</option>@foreach ($accounts as $account)<option value="{{ $account->id }}" @selected((string) ($filters['account_id'] ?? '') === (string) $account->id)>{{ $account->name }} · {{ $account->currency }}</option>@endforeach</select></div>
        <div class="space-y-1"><label for="filter_from" class="text-xs font-medium text-slate-600">De la data</label><input id="filter_from" type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        <div class="space-y-1"><label for="filter_to" class="text-xs font-medium text-slate-600">Până la data</label><input id="filter_to" type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        <div class="flex gap-2 sm:col-span-3"><button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Filtrează</button><a href="{{ route('transfers.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Resetează</a></div>
    </form>

    @if ($transfers->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center"><h2 class="font-semibold text-slate-900">Nu există transferuri pentru aceste filtre</h2><p class="mt-2 text-sm text-slate-500">Transferurile între conturile tale vor apărea aici.</p></section>
    @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><div class="divide-y divide-slate-100">
            @foreach ($transfers as $transfer)
                <a href="{{ route('transfers.show', $transfer) }}" class="flex flex-wrap items-center justify-between gap-4 px-5 py-4 transition hover:bg-slate-50 sm:px-6">
                    <div class="min-w-0"><p class="font-medium text-slate-900">{{ $transfer->description ?: 'Transfer între conturi' }}</p><p class="mt-1 text-sm text-slate-500">{{ $transfer->transfer_date->format('d.m.Y') }} · {{ $transfer->sourceAccount->name }} → {{ $transfer->destinationAccount->name }}</p></div>
                    <div class="text-right"><p class="font-semibold text-slate-900">−{{ $transfer->source_amount }} {{ $transfer->sourceAccount->currency }}</p><p class="text-sm text-emerald-700">+{{ $transfer->destination_amount }} {{ $transfer->destinationAccount->currency }}</p>@if ($transfer->sourceAccount->currency !== $transfer->destinationAccount->currency)<p class="text-xs text-slate-500">Curs istoric: {{ $transfer->exchange_rate }}</p>@endif</div>
                </a>
            @endforeach
        </div>@if ($transfers->hasPages())<div class="border-t border-slate-100 px-5 py-4">{{ $transfers->links() }}</div>@endif</div>
    @endif
</x-app-layout>

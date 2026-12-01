<x-app-layout title="Bugete">
    @if (in_array(session('status'), ['budget-created', 'budget-updated', 'budget-deleted'], true))
        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Bugetele au fost actualizate.</div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-slate-500">Cheltuielile sunt calculate pentru categoria selectată. Un buget de categorie părinte nu include subcategoriile.</p>
        <a href="{{ route('budgets.create') }}" class="rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white">Buget nou</a>
    </div>

    <form method="GET" action="{{ route('budgets.index') }}" class="mb-6 grid gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-3">
        <div class="space-y-1"><label for="filter_period" class="text-xs font-medium text-slate-600">Luna</label><input id="filter_period" type="month" name="period" value="{{ $filters['period'] ?? '' }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></div>
        <div class="space-y-1"><label for="filter_category" class="text-xs font-medium text-slate-600">Categorie</label><select id="filter_category" name="category_id" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"><option value="">Toate categoriile</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></div>
        <div class="flex items-end gap-2"><button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Filtrează</button><a href="{{ route('budgets.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Resetează</a></div>
    </form>

    @if ($budgets->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center"><h2 class="font-semibold text-slate-900">Nu există bugete pentru filtrele selectate</h2><p class="mt-2 text-sm text-slate-500">Adaugă un buget lunar pentru o categorie de cheltuieli.</p></section>
    @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><div class="divide-y divide-slate-100">
            @foreach ($budgets as $budget)
                @php($summary = $summaries[$budget->id])
                <a href="{{ route('budgets.show', $budget) }}" class="block px-5 py-5 transition hover:bg-slate-50 sm:px-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div><p class="font-semibold text-slate-900">{{ $budget->category->name }} · {{ $budget->period_start->format('m.Y') }}</p><p class="mt-1 text-sm text-slate-500">Limită {{ $budget->amount_limit }} {{ $budget->currency }} · Cheltuit {{ $summary['spent'] }} {{ $budget->currency }}</p></div>
                        <span @class(['rounded-full px-3 py-1 text-xs font-semibold', 'bg-rose-100 text-rose-700' => $summary['is_over_budget'], 'bg-emerald-100 text-emerald-700' => ! $summary['is_over_budget']])>{{ $summary['is_over_budget'] ? 'Depășit' : 'În limite' }}</span>
                    </div>
                    <div class="mt-4 flex flex-wrap justify-between gap-2 text-sm"><span class="text-slate-500">Rămas {{ $summary['remaining'] }} {{ $budget->currency }}</span><span class="font-medium text-slate-700">Utilizat {{ $summary['percentage'] }}%</span></div>
                </a>
            @endforeach
        </div>@if ($budgets->hasPages())<div class="border-t border-slate-100 px-5 py-4">{{ $budgets->links() }}</div>@endif</div>
    @endif
</x-app-layout>

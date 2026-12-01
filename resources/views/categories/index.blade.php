<x-app-layout title="Categoriile mele">
    @if (session('status') === 'category-created' || session('status') === 'category-updated')
        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Categoria a fost salvată.</div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-slate-500">Categorii personale pentru venituri și cheltuieli.</p>
        <a href="{{ route('categories.create') }}" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Adaugă o categorie</a>
    </div>

    @if ($categories->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <h2 class="text-base font-semibold text-slate-900">Nu ai categorii personalizate</h2>
            <p class="mt-2 text-sm text-slate-500">Categoriile implicite sunt disponibile pentru utilizatorii existenți și noi.</p>
        </section>
    @else
        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ($categories->groupBy(fn ($category) => $category->category_type->value) as $type => $typeCategories)
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-6">
                    <h2 class="mb-4 text-lg font-semibold text-slate-950">{{ $typeCategories->first()->category_type->label() }}</h2>
                    <ul class="space-y-3">
                        @foreach ($typeCategories as $category)
                            @include('categories.item', ['category' => $category])
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif
</x-app-layout>

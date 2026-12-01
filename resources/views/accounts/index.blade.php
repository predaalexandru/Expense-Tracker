<x-app-layout title="Conturile mele">
    @if (session('status') === 'account-created')
        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Contul a fost creat.</div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-slate-500">Conturile tale financiare, cu soldurile inițiale și curente.</p>
        <a href="{{ route('accounts.create') }}" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Adaugă un cont</a>
    </div>

    @if ($accounts->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <h2 class="text-base font-semibold text-slate-900">Nu ai încă niciun cont</h2>
            <p class="mt-2 text-sm text-slate-500">Creează un cont pentru a începe să-ți organizezi finanțele.</p>
            <a href="{{ route('accounts.create') }}" class="mt-5 inline-flex rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Creează primul cont</a>
        </section>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($accounts as $account)
                <a href="{{ route('accounts.show', $account) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] transition hover:border-indigo-200 hover:shadow-md">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="font-semibold text-slate-950">{{ $account->name }}</h2>
                            <p class="mt-1 text-sm text-slate-500">{{ $account->account_type->label() }}</p>
                        </div>
                        <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $account->is_active, 'bg-slate-100 text-slate-600' => ! $account->is_active])>{{ $account->is_active ? 'Activ' : 'Dezactivat' }}</span>
                    </div>
                    <div class="mt-6 grid gap-3 sm:grid-cols-2">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Sold inițial</p>
                            <p class="mt-1 text-lg font-semibold tracking-tight text-slate-700">{{ $openingBalances[$account->id] }} <span class="text-sm font-medium text-slate-500">{{ $account->currency }}</span></p>
                        </div>
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Sold curent</p>
                            <p class="mt-1 text-xl font-semibold tracking-tight text-slate-900">{{ $balances[$account->id] }} <span class="text-sm font-medium text-slate-500">{{ $account->currency }}</span></p>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</x-app-layout>

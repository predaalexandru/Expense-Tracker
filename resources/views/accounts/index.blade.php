<x-app-layout title="Conturile mele">
    @if (session('status') === 'account-created')
        <x-ui.alert variant="success" class="mb-6">Contul a fost creat.</x-ui.alert>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-slate-500">Conturile tale financiare, cu soldurile inițiale și curente.</p>
        <x-ui.button :href="route('accounts.create')">Adaugă un cont</x-ui.button>
    </div>

    @if ($accounts->isEmpty())
        <x-ui.card padding="none" class="border-dashed px-6 py-12 text-center">
            <h2 class="text-base font-semibold text-slate-900">Nu ai încă niciun cont</h2>
            <p class="mt-2 text-sm text-slate-500">Creează un cont pentru a începe să-ți organizezi finanțele.</p>
            <x-ui.button :href="route('accounts.create')" variant="secondary" size="sm" class="mt-5">Creează primul cont</x-ui.button>
        </x-ui.card>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($accounts as $account)
                <x-ui.card :href="route('accounts.show', $account)" padding="sm">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="font-semibold text-slate-950">{{ $account->name }}</h2>
                            <p class="mt-1 text-sm text-slate-500">{{ $account->account_type->label() }}</p>
                        </div>
                        <x-ui.badge :variant="$account->is_active ? 'success' : 'neutral'">{{ $account->is_active ? 'Activ' : 'Dezactivat' }}</x-ui.badge>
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
                </x-ui.card>
            @endforeach
        </div>
    @endif
</x-app-layout>

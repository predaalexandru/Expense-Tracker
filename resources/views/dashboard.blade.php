<x-app-layout title="Prezentare financiară">
    <div class="space-y-8">
        <section class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium text-indigo-700">Situația ta financiară</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Bun venit, {{ auth()->user()->name }}</h2>
                <p class="mt-2 text-sm text-slate-500">Indicatorii lunari includ datele de la {{ $summary['period']['start_date'] }} până la {{ $summary['period']['end_date'] }}, în fusul orar {{ auth()->user()->timezone }}.</p>
            </div>
            <a href="{{ route('transactions.create') }}" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Adaugă o tranzacție</a>
        </section>

        <section aria-labelledby="monthly-summary-heading" class="space-y-4">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h3 id="monthly-summary-heading" class="text-lg font-semibold text-slate-950">Rezumat financiar</h3>
                    <p class="mt-1 text-sm text-slate-500">Comparația este făcută până la aceeași zi calendaristică din luna precedentă.</p>
                </div>
            </div>
            @forelse ($summary['currencies'] as $currency => $metrics)
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="mb-4 flex items-center justify-between">
                        <h4 class="font-semibold text-slate-900">{{ $currency }}</h4>
                        <span class="text-xs font-medium text-slate-500">Luna curentă</span>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach (['income' => 'Venituri', 'expense' => 'Cheltuieli', 'net' => 'Diferență venituri − cheltuieli'] as $metric => $label)
                            @php($data = $metrics[$metric])
                            <article class="rounded-xl bg-slate-50 p-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p>
                                <p class="mt-2 text-xl font-semibold tracking-tight {{ $metric === 'expense' ? 'text-rose-700' : ($metric === 'net' && str_starts_with($data['current'], '-') ? 'text-rose-700' : 'text-slate-950') }}">{{ $data['current'] }} <span class="text-sm font-medium text-slate-500">{{ $currency }}</span></p>
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                                    <span>Față de {{ $data['previous'] }} {{ $currency }}</span>
                                    <span class="font-semibold text-slate-600">
                                        {{ str_starts_with($data['difference'], '-') ? '' : '+' }}{{ $data['difference'] }}
                                        @if ($data['percentage_change'] === null)
                                            · variație % indisponibilă
                                        @else
                                            · {{ $data['percentage_change'] }}%
                                        @endif
                                    </span>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-500">Nu există monede disponibile pentru rezumat.</p>
            @endforelse
        </section>

        <section aria-labelledby="account-balances-heading" class="space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h3 id="account-balances-heading" class="text-lg font-semibold text-slate-950">Solduri conturi</h3>
                    <p class="mt-1 text-sm text-slate-500">Soldurile sunt curente și includ întregul istoric; totalurile rămân separate pe monedă.</p>
                </div>
                <a href="{{ route('accounts.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Toate conturile</a>
            </div>
            @if ($summary['accounts']->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-500">Nu ai încă niciun cont. Adaugă un cont pentru a vedea soldurile.</div>
            @else
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($summary['accounts'] as $account)
                        <a href="{{ route('accounts.show', $account) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-200 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h4 class="truncate font-semibold text-slate-950">{{ $account->name }}</h4>
                                    <p class="mt-1 text-sm text-slate-500">{{ $account->account_type->label() }} · {{ $account->currency }}</p>
                                </div>
                                <span @class(['shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $account->is_active, 'bg-slate-100 text-slate-600' => ! $account->is_active])>{{ $account->is_active ? 'Activ' : 'Inactiv' }}</span>
                            </div>
                            <p class="mt-5 text-xs font-medium uppercase tracking-wide text-slate-500">Sold curent</p>
                            <p @class(['mt-1 text-2xl font-semibold tracking-tight', 'text-rose-700' => str_starts_with($summary['balances'][$account->id], '-') && $account->account_type === \App\Enums\AccountType::CreditCard, 'text-slate-950' => ! (str_starts_with($summary['balances'][$account->id], '-') && $account->account_type === \App\Enums\AccountType::CreditCard)])>
                                {{ $summary['balances'][$account->id] }} <span class="text-base font-medium text-slate-500">{{ $account->currency }}</span>
                            </p>
                            @if ($account->account_type === \App\Enums\AccountType::CreditCard)
                                <p class="mt-2 text-xs text-slate-500">La cardul de credit, un sold negativ reprezintă datorie.</p>
                            @endif
                        </a>
                    @endforeach
                </div>
                @foreach ($summary['account_balances'] as $currency => $balance)
                    <p class="text-right text-sm font-semibold text-slate-700">Total conturi în {{ $currency }}: {{ $balance }} {{ $currency }}</p>
                @endforeach
            @endif
        </section>

        <section aria-labelledby="evolution-heading" class="space-y-4">
            <div>
                <h3 id="evolution-heading" class="text-lg font-semibold text-slate-950">Evoluție lunară</h3>
                <p class="mt-1 text-sm text-slate-500">Veniturile și cheltuielile sunt afișate separat pentru fiecare monedă.</p>
            </div>
            @foreach ($summary['evolution'] as $currency => $months)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h4 class="font-semibold text-slate-900">{{ $currency }}</h4>
                    <div class="mt-5 grid grid-cols-6 gap-2 sm:gap-4">
                        @foreach ($months as $month)
                            <div class="min-w-0 text-center">
                                <div class="flex h-32 items-end justify-center gap-1 rounded-lg bg-slate-50 px-1 py-2 sm:gap-2 sm:px-2" role="img" aria-label="{{ $month['label'] }} {{ $currency }}: venituri {{ $month['income'] }}, cheltuieli {{ $month['expense'] }}">
                                    <div aria-hidden="true" class="w-2/5 rounded-t bg-emerald-500 transition-all" style="height: {{ $month['income_width'] }}%"></div>
                                    <div aria-hidden="true" class="w-2/5 rounded-t bg-rose-400 transition-all" style="height: {{ $month['expense_width'] }}%"></div>
                                </div>
                                <p class="mt-2 truncate text-[11px] text-slate-500 sm:text-xs">{{ $month['label'] }}</p>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-4 flex flex-wrap gap-4 text-xs text-slate-600">
                        <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-sm bg-emerald-500"></span>Venituri</span>
                        <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-sm bg-rose-400"></span>Cheltuieli</span>
                    </div>
                </div>
            @endforeach
        </section>

        <section aria-labelledby="budgets-heading" class="space-y-4">
            <div class="flex items-end justify-between gap-3">
                <div>
                    <h3 id="budgets-heading" class="text-lg font-semibold text-slate-950">Bugete active</h3>
                    <p class="mt-1 text-sm text-slate-500">Avertizarea vizuală apare de la 80% din limită.</p>
                </div>
                <a href="{{ route('budgets.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Toate bugetele</a>
            </div>
            @if ($summary['budgets']->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-500">Nu ai bugete active în perioada curentă.</div>
            @else
                <div class="grid gap-4 lg:grid-cols-2">
                    @foreach ($summary['budgets'] as $budget)
                        @php($budgetSummary = $summary['budget_summaries'][$budget->id])
                        <a href="{{ route('budgets.show', $budget) }}" @class(['rounded-2xl border bg-white p-5 shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600', 'border-rose-200' => $budgetSummary['is_over_budget'], 'border-amber-200' => $budgetSummary['near_limit'] && ! $budgetSummary['is_over_budget'], 'border-slate-200' => ! $budgetSummary['near_limit']])>
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h4 class="font-semibold text-slate-950">{{ $budget->category->name }}</h4>
                                    <p class="mt-1 text-sm text-slate-500">Limită {{ $budgetSummary['limit'] }} {{ $budget->currency }}</p>
                                </div>
                                <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-rose-100 text-rose-800' => $budgetSummary['is_over_budget'], 'bg-amber-100 text-amber-800' => $budgetSummary['near_limit'] && ! $budgetSummary['is_over_budget'], 'bg-emerald-50 text-emerald-700' => ! $budgetSummary['near_limit']])>
                                    {{ $budgetSummary['is_over_budget'] ? 'Depășit' : ($budgetSummary['near_limit'] ? 'Aproape de limită' : 'În limite') }}
                                </span>
                            </div>
                            <div class="mt-4 flex flex-wrap justify-between gap-2 text-sm">
                                <span class="text-slate-600">Cheltuit {{ $budgetSummary['spent'] }} {{ $budget->currency }}</span>
                                <span class="font-medium text-slate-800">Rămas {{ $budgetSummary['remaining'] }} {{ $budget->currency }}</span>
                            </div>
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Progres buget {{ $budget->category->name }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $budgetSummary['progress_width'] }}">
                                <div @class(['h-full rounded-full transition-all', 'bg-rose-500' => $budgetSummary['is_over_budget'], 'bg-amber-500' => $budgetSummary['near_limit'] && ! $budgetSummary['is_over_budget'], 'bg-indigo-500' => ! $budgetSummary['near_limit']]) style="width: {{ $budgetSummary['progress_width'] }}%"></div>
                            </div>
                            <p class="mt-2 text-right text-xs font-medium text-slate-500">{{ $budgetSummary['percentage'] }}% utilizat</p>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <div class="grid gap-8 xl:grid-cols-2">
            <section aria-labelledby="recent-transactions-heading" class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 id="recent-transactions-heading" class="text-lg font-semibold text-slate-950">Tranzacții recente</h3>
                        <p class="mt-1 text-sm text-slate-500">Veniturile și cheltuielile nu includ transferurile.</p>
                    </div>
                    <a href="{{ route('transactions.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Toate</a>
                </div>
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <ul class="divide-y divide-slate-100">
                        @forelse ($summary['transactions'] as $transaction)
                            <li class="flex items-center justify-between gap-3 px-4 py-4 sm:px-5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900">{{ $transaction['description'] ?: $transaction['category'] }}</p>
                                    <p class="mt-1 truncate text-xs text-slate-500">{{ $transaction['date'] }} · {{ $transaction['account'] }} · {{ $transaction['category'] }}</p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p @class(['text-sm font-semibold', 'text-emerald-700' => $transaction['type'] === 'income', 'text-rose-700' => $transaction['type'] === 'expense'])>{{ $transaction['type'] === 'income' ? '+' : '−' }}{{ $transaction['amount'] }} {{ $transaction['currency'] }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $transaction['type_label'] }}</p>
                                </div>
                            </li>
                        @empty
                            <li class="px-5 py-8 text-center text-sm text-slate-500">Nu există tranzacții încă.</li>
                        @endforelse
                    </ul>
                </div>
            </section>

            <section aria-labelledby="recent-transfers-heading" class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 id="recent-transfers-heading" class="text-lg font-semibold text-slate-950">Transferuri recente</h3>
                        <p class="mt-1 text-sm text-slate-500">Afișate separat de venituri și cheltuieli.</p>
                    </div>
                    <a href="{{ route('transfers.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Toate</a>
                </div>
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <ul class="divide-y divide-slate-100">
                        @forelse ($summary['transfers'] as $transfer)
                            <li class="px-4 py-4 sm:px-5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-900">{{ $transfer['source_account'] }} → {{ $transfer['destination_account'] }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $transfer['date'] }} · {{ $transfer['description'] ?: 'Transfer' }}</p>
                                    </div>
                                    <p class="shrink-0 text-right text-sm font-semibold text-slate-800">{{ $transfer['source_amount'] }} {{ $transfer['source_currency'] }}</p>
                                </div>
                                @if ($transfer['source_currency'] !== $transfer['destination_currency'])
                                    <p class="mt-2 text-xs text-slate-600">Primit {{ $transfer['destination_amount'] }} {{ $transfer['destination_currency'] }} · Curs istoric {{ $transfer['exchange_rate'] }}</p>
                                @endif
                            </li>
                        @empty
                            <li class="px-5 py-8 text-center text-sm text-slate-500">Nu există transferuri încă.</li>
                        @endforelse
                    </ul>
                </div>
            </section>
        </div>

        <section aria-labelledby="recent-notifications-heading" class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 id="recent-notifications-heading" class="text-lg font-semibold text-slate-950">Notificări recente</h3>
                    <p class="mt-1 text-sm text-slate-500">Notificările necitite sunt marcate cu punct; numărul lor apare în meniul lateral.</p>
                </div>
                <a href="{{ route('notifications.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Toate notificările</a>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white px-5 shadow-sm">
                <ul class="divide-y divide-slate-100">
                    @forelse ($summary['notifications'] as $notification)
                        <li class="flex items-center justify-between gap-4 py-4">
                            <div class="flex min-w-0 items-center gap-3">
                                <span @class(['size-2 shrink-0 rounded-full', 'bg-indigo-500' => ! $notification['is_read'], 'bg-slate-200' => $notification['is_read']])></span>
                                <p class="text-sm {{ $notification['is_read'] ? 'text-slate-600' : 'font-semibold text-slate-900' }}">{{ $notification['message'] }}</p>
                            </div>
                            <time class="shrink-0 text-xs text-slate-500">{{ $notification['created_at']?->format('d.m.Y H:i') }}</time>
                        </li>
                    @empty
                        <li class="py-8 text-center text-sm text-slate-500">Nu ai notificări încă.</li>
                    @endforelse
                </ul>
            </div>
        </section>
    </div>
</x-app-layout>

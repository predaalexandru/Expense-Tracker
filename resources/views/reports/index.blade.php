<x-app-layout title="Rapoarte financiare">
    <div class="space-y-8">
        <section class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-indigo-700">Analiză financiară</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Rapoarte</h2>
                <p class="mt-2 text-sm text-slate-500">Date calendaristice în fusul {{ auth()->user()->timezone }}. Monedele sunt păstrate separat.</p>
            </div>
        </section>

        <form method="GET" action="{{ route('reports.index') }}" class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-3">
            <div class="space-y-1">
                <label for="start_date" class="text-xs font-medium text-slate-600">Data de început</label>
                <input id="start_date" name="start_date" type="date" value="{{ $filters['start_date'] ?? $period->startDate }}" @error('start_date') aria-invalid="true" aria-describedby="start_date-error" @enderror class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                @error('start_date')<p id="start_date-error" role="alert" class="text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div class="space-y-1">
                <label for="end_date" class="text-xs font-medium text-slate-600">Data de sfârșit</label>
                <input id="end_date" name="end_date" type="date" value="{{ $filters['end_date'] ?? $period->endDate }}" @error('end_date') aria-invalid="true" aria-describedby="end_date-error" @enderror class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                @error('end_date')<p id="end_date-error" role="alert" class="text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div class="space-y-1">
                <label for="account_id" class="text-xs font-medium text-slate-600">Cont</label>
                <select id="account_id" name="account_id" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    <option value="">Toate conturile</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected((string) ($filters['account_id'] ?? '') === (string) $account->id)>{{ $account->name }} · {{ $account->currency }}</option>
                    @endforeach
                </select>
                @error('account_id')<p class="text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div class="space-y-1">
                <label for="category_id" class="text-xs font-medium text-slate-600">Categorie</label>
                <select id="category_id" name="category_id" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    <option value="">Toate categoriile</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }} · {{ $category->category_type->label() }}</option>
                    @endforeach
                </select>
                @error('category_id')<p class="text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div class="space-y-1">
                <label for="transaction_type" class="text-xs font-medium text-slate-600">Tip tranzacție</label>
                <select id="transaction_type" name="transaction_type" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    <option value="">Venituri și cheltuieli</option>
                    <option value="income" @selected(($filters['transaction_type'] ?? '') === 'income')>Venituri</option>
                    <option value="expense" @selected(($filters['transaction_type'] ?? '') === 'expense')>Cheltuieli</option>
                </select>
                @error('transaction_type')<p class="text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div class="space-y-1">
                <label for="currency" class="text-xs font-medium text-slate-600">Monedă</label>
                <select id="currency" name="currency" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    <option value="">Toate monedele</option>
                    @foreach (array_keys(config('currencies.supported')) as $currency)
                        <option value="{{ $currency }}" @selected(($filters['currency'] ?? '') === $currency)>{{ $currency }}</option>
                    @endforeach
                </select>
                @error('currency')<p class="text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
                <div class="flex flex-wrap items-end gap-2 sm:col-span-2 xl:col-span-3">
                <button type="submit" class="rounded-lg bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Aplică filtrele</button>
                <button type="submit" formaction="{{ route('reports.export') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Descarcă CSV</button>
                <a href="{{ route('reports.index') }}" class="rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-500 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Resetează</a>
            </div>
            <p class="text-xs text-slate-500 sm:col-span-2 xl:col-span-3">Categoria și tipul filtrează tranzacțiile. Transferurile sunt filtrate după perioadă, cont și monedă și rămân într-o secțiune separată.</p>
        </form>

        <section aria-labelledby="report-summary-heading" class="space-y-4">
            <div>
                <h3 id="report-summary-heading" class="text-lg font-semibold text-slate-950">Rezumat financiar</h3>
                <p class="mt-1 text-sm text-slate-500">{{ $period->startDate }} – {{ $period->endDate }} · comparație cu {{ $presentation['previous_period']['start_date'] }} – {{ $presentation['previous_period']['end_date'] }}</p>
            </div>
            @forelse ($presentation['currencies'] as $currency => $data)
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <h4 class="mb-4 font-semibold text-slate-900">{{ $currency }}</h4>
                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach (['income' => 'Venituri', 'expense' => 'Cheltuieli', 'net' => 'Diferență venituri − cheltuieli'] as $type => $label)
                            @php($metric = $data['comparison'][$type])
                            <article class="rounded-xl bg-slate-50 p-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p>
                                <p class="mt-2 text-xl font-semibold tracking-tight {{ $type === 'expense' ? 'text-rose-700' : ($type === 'net' && str_starts_with($data['totals'][$type], '-') ? 'text-rose-700' : 'text-slate-950') }}">{{ $data['totals'][$type] }} {{ $currency }}</p>
                                <p class="mt-2 text-xs text-slate-500">Perioada anterioară: {{ $metric['previous'] }} {{ $currency }}</p>
                                <p class="mt-1 text-xs font-medium text-slate-600">
                                    Diferență {{ str_starts_with($metric['difference'], '-') ? '' : '+' }}{{ $metric['difference'] }} {{ $currency }}
                                    @if ($metric['percentage_change'] === null)
                                        · variație procentuală indisponibilă
                                    @else
                                        · {{ $metric['percentage_change'] }}%
                                    @endif
                                </p>
                            </article>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-500">Nu există venituri sau cheltuieli pentru filtrele selectate.</div>
            @endforelse
        </section>

        <section aria-labelledby="monthly-evolution-heading" class="space-y-4">
            <div>
                <h3 id="monthly-evolution-heading" class="text-lg font-semibold text-slate-950">Venituri și cheltuieli pe lună</h3>
                <p class="mt-1 text-sm text-slate-500">Barele se compară numai cu alte valori din aceeași monedă.</p>
            </div>
            @forelse ($presentation['evolution'] as $currency => $months)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h4 class="font-semibold text-slate-900">{{ $currency }}</h4>
                    <div class="mt-5 overflow-x-auto pb-2">
                        <div class="grid min-w-[600px] grid-flow-col auto-cols-fr gap-3">
                            @foreach ($months as $month)
                                <div class="min-w-0 text-center">
                                    <div class="flex h-36 items-end justify-center gap-2 rounded-lg bg-slate-50 px-2 py-2" role="img" aria-label="{{ $month['month'] }} {{ $currency }}: venituri {{ $month['income'] }}, cheltuieli {{ $month['expense'] }}">
                                        <div aria-hidden="true" class="w-2/5 rounded-t bg-emerald-500" style="height: {{ $month['income_width'] }}%"></div>
                                        <div aria-hidden="true" class="w-2/5 rounded-t bg-rose-400" style="height: {{ $month['expense_width'] }}%"></div>
                                    </div>
                                    <p class="mt-2 truncate text-xs text-slate-500">{{ $month['month'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="mt-3 flex gap-4 text-xs text-slate-600">
                        <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-sm bg-emerald-500"></span>Venituri</span>
                        <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-sm bg-rose-400"></span>Cheltuieli</span>
                    </div>
                </div>
            @empty
                <p class="rounded-xl bg-white p-5 text-sm text-slate-500">Nu există date pentru evoluția lunară.</p>
            @endforelse
        </section>

        <section aria-labelledby="category-analysis-heading" class="space-y-4">
            <div>
                <h3 id="category-analysis-heading" class="text-lg font-semibold text-slate-950">Analiză pe categorii</h3>
                <p class="mt-1 text-sm text-slate-500">Fiecare categorie este calculată independent; o categorie părinte nu include automat subcategoriile.</p>
            </div>
            @forelse ($presentation['currencies'] as $currency => $data)
                @foreach (['expense' => 'Cheltuieli', 'income' => 'Venituri'] as $type => $label)
                    @if ($data['categories'][$type] !== [])
                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                                <h4 class="font-semibold text-slate-900">{{ $label }} · {{ $currency }}</h4>
                                <span class="text-xs text-slate-500">Pondere în totalul {{ strtolower($label) }}</span>
                            </div>
                            <ul class="divide-y divide-slate-100">
                                @foreach ($data['categories'][$type] as $category)
                                    <li class="grid gap-2 px-5 py-4 sm:grid-cols-[minmax(0,1fr)_auto_auto] sm:items-center sm:gap-5">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-medium text-slate-900">{{ $category['name'] }}</p>
                                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                                <div class="h-full rounded-full {{ $type === 'expense' ? 'bg-rose-400' : 'bg-emerald-500' }}" style="width: {{ $category['share_percentage'] ?? '0.0' }}%"></div>
                                            </div>
                                        </div>
                                        <span class="text-sm font-semibold text-slate-800">{{ $category['amount'] }} {{ $currency }}</span>
                                        <span class="text-xs font-medium text-slate-500">{{ $category['share_percentage'] ?? '0.0' }}%</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            @empty
                <p class="rounded-xl bg-white p-5 text-sm text-slate-500">Nu există categorii în perioada selectată.</p>
            @endforelse
        </section>

        <section aria-labelledby="transfer-report-heading" class="space-y-4">
            <div>
                <h3 id="transfer-report-heading" class="text-lg font-semibold text-slate-950">Transferuri</h3>
                <p class="mt-1 text-sm text-slate-500">Transferurile nu sunt venituri sau cheltuieli. Pentru schimburi valutare sunt păstrate sumele și cursul istoric.</p>
            </div>
            @if ($presentation['transfer_totals'] !== [])
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($presentation['transfer_totals'] as $currency => $totals)
                        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <h4 class="font-semibold text-slate-900">{{ $currency }}</h4>
                            <p class="mt-3 text-sm text-slate-600">Trimise <span class="font-semibold text-slate-900">{{ $totals['outgoing'] }} {{ $currency }}</span></p>
                            <p class="mt-1 text-sm text-slate-600">Primite <span class="font-semibold text-slate-900">{{ $totals['incoming'] }} {{ $currency }}</span></p>
                        </article>
                    @endforeach
                </div>
            @endif
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <ul class="divide-y divide-slate-100">
                    @forelse ($transferDetails as $transfer)
                        <li class="px-4 py-4 sm:px-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900">{{ $transfer->source_account_name }} → {{ $transfer->destination_account_name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $transfer->transfer_date }} · {{ $transfer->description ?: 'Transfer' }}</p>
                                </div>
                                <p class="max-w-full break-words text-sm font-semibold tabular-nums text-slate-800 sm:text-right">{{ $transfer->source_amount_display }} {{ $transfer->source_currency }} → {{ $transfer->destination_amount_display }} {{ $transfer->destination_currency }}</p>
                            </div>
                            @if ($transfer->source_currency !== $transfer->destination_currency)
                                <p class="mt-2 text-xs text-slate-500">Curs istoric: {{ $transfer->exchange_rate_decimal }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-slate-500">Nu există transferuri pentru filtrele selectate.</li>
                    @endforelse
                </ul>
                @if ($transferDetails->hasPages())
                    <div class="border-t border-slate-100 px-5 py-4">{{ $transferDetails->links() }}</div>
                @endif
            </div>
        </section>
    </div>
</x-app-layout>

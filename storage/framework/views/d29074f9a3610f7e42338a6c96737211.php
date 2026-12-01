<?php if (isset($component)) { $__componentOriginal4619374cef299e94fd7263111d0abc69 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4619374cef299e94fd7263111d0abc69 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.app-layout','data' => ['title' => 'Prezentare financiară']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('app-layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Prezentare financiară']); ?>
    <div class="space-y-8">
        <section class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium text-indigo-700">Situația ta financiară</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Bun venit, <?php echo e(auth()->user()->name); ?></h2>
                <p class="mt-2 text-sm text-slate-500">Indicatorii lunari includ datele de la <?php echo e($summary['period']['start_date']); ?> până la <?php echo e($summary['period']['end_date']); ?>, în fusul orar <?php echo e(auth()->user()->timezone); ?>.</p>
            </div>
            <a href="<?php echo e(route('transactions.create')); ?>" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Adaugă o tranzacție</a>
        </section>

        <section aria-labelledby="monthly-summary-heading" class="space-y-4">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h3 id="monthly-summary-heading" class="text-lg font-semibold text-slate-950">Rezumat financiar</h3>
                    <p class="mt-1 text-sm text-slate-500">Comparația este făcută până la aceeași zi calendaristică din luna precedentă.</p>
                </div>
            </div>
            <?php $__empty_1 = true; $__currentLoopData = $summary['currencies']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $currency => $metrics): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="mb-4 flex items-center justify-between">
                        <h4 class="font-semibold text-slate-900"><?php echo e($currency); ?></h4>
                        <span class="text-xs font-medium text-slate-500">Luna curentă</span>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        <?php $__currentLoopData = ['income' => 'Venituri', 'expense' => 'Cheltuieli', 'net' => 'Diferență venituri − cheltuieli']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $metric => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php ($data = $metrics[$metric]); ?>
                            <article class="rounded-xl bg-slate-50 p-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500"><?php echo e($label); ?></p>
                                <p class="mt-2 text-xl font-semibold tracking-tight <?php echo e($metric === 'expense' ? 'text-rose-700' : ($metric === 'net' && str_starts_with($data['current'], '-') ? 'text-rose-700' : 'text-slate-950')); ?>"><?php echo e($data['current']); ?> <span class="text-sm font-medium text-slate-500"><?php echo e($currency); ?></span></p>
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                                    <span>Față de <?php echo e($data['previous']); ?> <?php echo e($currency); ?></span>
                                    <span class="font-semibold text-slate-600">
                                        <?php echo e(str_starts_with($data['difference'], '-') ? '' : '+'); ?><?php echo e($data['difference']); ?>

                                        <?php if($data['percentage_change'] === null): ?>
                                            · variație % indisponibilă
                                        <?php else: ?>
                                            · <?php echo e($data['percentage_change']); ?>%
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </article>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-500">Nu există monede disponibile pentru rezumat.</p>
            <?php endif; ?>
        </section>

        <section aria-labelledby="account-balances-heading" class="space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h3 id="account-balances-heading" class="text-lg font-semibold text-slate-950">Solduri conturi</h3>
                    <p class="mt-1 text-sm text-slate-500">Soldurile sunt curente și includ întregul istoric; totalurile rămân separate pe monedă.</p>
                </div>
                <a href="<?php echo e(route('accounts.index')); ?>" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Toate conturile</a>
            </div>
            <?php if($summary['accounts']->isEmpty()): ?>
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-500">Nu ai încă niciun cont. Adaugă un cont pentru a vedea soldurile.</div>
            <?php else: ?>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <?php $__currentLoopData = $summary['accounts']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e(route('accounts.show', $account)); ?>" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-200 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h4 class="truncate font-semibold text-slate-950"><?php echo e($account->name); ?></h4>
                                    <p class="mt-1 text-sm text-slate-500"><?php echo e($account->account_type->label()); ?> · <?php echo e($account->currency); ?></p>
                                </div>
                                <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $account->is_active, 'bg-slate-100 text-slate-600' => ! $account->is_active]); ?>"><?php echo e($account->is_active ? 'Activ' : 'Inactiv'); ?></span>
                            </div>
                            <p class="mt-5 text-xs font-medium uppercase tracking-wide text-slate-500">Sold curent</p>
                            <p class="<?php echo \Illuminate\Support\Arr::toCssClasses(['mt-1 text-2xl font-semibold tracking-tight', 'text-rose-700' => str_starts_with($summary['balances'][$account->id], '-') && $account->account_type === \App\Enums\AccountType::CreditCard, 'text-slate-950' => ! (str_starts_with($summary['balances'][$account->id], '-') && $account->account_type === \App\Enums\AccountType::CreditCard)]); ?>">
                                <?php echo e($summary['balances'][$account->id]); ?> <span class="text-base font-medium text-slate-500"><?php echo e($account->currency); ?></span>
                            </p>
                            <?php if($account->account_type === \App\Enums\AccountType::CreditCard): ?>
                                <p class="mt-2 text-xs text-slate-500">La cardul de credit, un sold negativ reprezintă datorie.</p>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <?php $__currentLoopData = $summary['account_balances']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $currency => $balance): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <p class="text-right text-sm font-semibold text-slate-700">Total conturi în <?php echo e($currency); ?>: <?php echo e($balance); ?> <?php echo e($currency); ?></p>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php endif; ?>
        </section>

        <section aria-labelledby="evolution-heading" class="space-y-4">
            <div>
                <h3 id="evolution-heading" class="text-lg font-semibold text-slate-950">Evoluție lunară</h3>
                <p class="mt-1 text-sm text-slate-500">Veniturile și cheltuielile sunt afișate separat pentru fiecare monedă.</p>
            </div>
            <?php $__currentLoopData = $summary['evolution']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $currency => $months): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h4 class="font-semibold text-slate-900"><?php echo e($currency); ?></h4>
                    <div class="mt-5 grid grid-cols-6 gap-2 sm:gap-4">
                        <?php $__currentLoopData = $months; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $month): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="min-w-0 text-center">
                                <div class="flex h-32 items-end justify-center gap-1 rounded-lg bg-slate-50 px-1 py-2 sm:gap-2 sm:px-2" role="img" aria-label="<?php echo e($month['label']); ?> <?php echo e($currency); ?>: venituri <?php echo e($month['income']); ?>, cheltuieli <?php echo e($month['expense']); ?>">
                                    <div aria-hidden="true" class="w-2/5 rounded-t bg-emerald-500 transition-all" style="height: <?php echo e($month['income_width']); ?>%"></div>
                                    <div aria-hidden="true" class="w-2/5 rounded-t bg-rose-400 transition-all" style="height: <?php echo e($month['expense_width']); ?>%"></div>
                                </div>
                                <p class="mt-2 truncate text-[11px] text-slate-500 sm:text-xs"><?php echo e($month['label']); ?></p>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-4 text-xs text-slate-600">
                        <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-sm bg-emerald-500"></span>Venituri</span>
                        <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-sm bg-rose-400"></span>Cheltuieli</span>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </section>

        <section aria-labelledby="budgets-heading" class="space-y-4">
            <div class="flex items-end justify-between gap-3">
                <div>
                    <h3 id="budgets-heading" class="text-lg font-semibold text-slate-950">Bugete active</h3>
                    <p class="mt-1 text-sm text-slate-500">Avertizarea vizuală apare de la 80% din limită.</p>
                </div>
                <a href="<?php echo e(route('budgets.index')); ?>" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Toate bugetele</a>
            </div>
            <?php if($summary['budgets']->isEmpty()): ?>
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-500">Nu ai bugete active în perioada curentă.</div>
            <?php else: ?>
                <div class="grid gap-4 lg:grid-cols-2">
                    <?php $__currentLoopData = $summary['budgets']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $budget): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php ($budgetSummary = $summary['budget_summaries'][$budget->id]); ?>
                        <a href="<?php echo e(route('budgets.show', $budget)); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['rounded-2xl border bg-white p-5 shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600', 'border-rose-200' => $budgetSummary['is_over_budget'], 'border-amber-200' => $budgetSummary['near_limit'] && ! $budgetSummary['is_over_budget'], 'border-slate-200' => ! $budgetSummary['near_limit']]); ?>">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h4 class="font-semibold text-slate-950"><?php echo e($budget->category->name); ?></h4>
                                    <p class="mt-1 text-sm text-slate-500">Limită <?php echo e($budgetSummary['limit']); ?> <?php echo e($budget->currency); ?></p>
                                </div>
                                <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-rose-100 text-rose-800' => $budgetSummary['is_over_budget'], 'bg-amber-100 text-amber-800' => $budgetSummary['near_limit'] && ! $budgetSummary['is_over_budget'], 'bg-emerald-50 text-emerald-700' => ! $budgetSummary['near_limit']]); ?>">
                                    <?php echo e($budgetSummary['is_over_budget'] ? 'Depășit' : ($budgetSummary['near_limit'] ? 'Aproape de limită' : 'În limite')); ?>

                                </span>
                            </div>
                            <div class="mt-4 flex flex-wrap justify-between gap-2 text-sm">
                                <span class="text-slate-600">Cheltuit <?php echo e($budgetSummary['spent']); ?> <?php echo e($budget->currency); ?></span>
                                <span class="font-medium text-slate-800">Rămas <?php echo e($budgetSummary['remaining']); ?> <?php echo e($budget->currency); ?></span>
                            </div>
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Progres buget <?php echo e($budget->category->name); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo e($budgetSummary['progress_width']); ?>">
                                <div class="<?php echo \Illuminate\Support\Arr::toCssClasses(['h-full rounded-full transition-all', 'bg-rose-500' => $budgetSummary['is_over_budget'], 'bg-amber-500' => $budgetSummary['near_limit'] && ! $budgetSummary['is_over_budget'], 'bg-indigo-500' => ! $budgetSummary['near_limit']]); ?>" style="width: <?php echo e($budgetSummary['progress_width']); ?>%"></div>
                            </div>
                            <p class="mt-2 text-right text-xs font-medium text-slate-500"><?php echo e($budgetSummary['percentage']); ?>% utilizat</p>
                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>
        </section>

        <div class="grid gap-8 xl:grid-cols-2">
            <section aria-labelledby="recent-transactions-heading" class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 id="recent-transactions-heading" class="text-lg font-semibold text-slate-950">Tranzacții recente</h3>
                        <p class="mt-1 text-sm text-slate-500">Veniturile și cheltuielile nu includ transferurile.</p>
                    </div>
                    <a href="<?php echo e(route('transactions.index')); ?>" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Toate</a>
                </div>
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <ul class="divide-y divide-slate-100">
                        <?php $__empty_1 = true; $__currentLoopData = $summary['transactions']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $transaction): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <li class="flex items-center justify-between gap-3 px-4 py-4 sm:px-5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900"><?php echo e($transaction['description'] ?: $transaction['category']); ?></p>
                                    <p class="mt-1 truncate text-xs text-slate-500"><?php echo e($transaction['date']); ?> · <?php echo e($transaction['account']); ?> · <?php echo e($transaction['category']); ?></p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="<?php echo \Illuminate\Support\Arr::toCssClasses(['text-sm font-semibold', 'text-emerald-700' => $transaction['type'] === 'income', 'text-rose-700' => $transaction['type'] === 'expense']); ?>"><?php echo e($transaction['type'] === 'income' ? '+' : '−'); ?><?php echo e($transaction['amount']); ?> <?php echo e($transaction['currency']); ?></p>
                                    <p class="mt-1 text-xs text-slate-500"><?php echo e($transaction['type_label']); ?></p>
                                </div>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <li class="px-5 py-8 text-center text-sm text-slate-500">Nu există tranzacții încă.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </section>

            <section aria-labelledby="recent-transfers-heading" class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 id="recent-transfers-heading" class="text-lg font-semibold text-slate-950">Transferuri recente</h3>
                        <p class="mt-1 text-sm text-slate-500">Afișate separat de venituri și cheltuieli.</p>
                    </div>
                    <a href="<?php echo e(route('transfers.index')); ?>" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Toate</a>
                </div>
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <ul class="divide-y divide-slate-100">
                        <?php $__empty_1 = true; $__currentLoopData = $summary['transfers']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $transfer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <li class="px-4 py-4 sm:px-5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-900"><?php echo e($transfer['source_account']); ?> → <?php echo e($transfer['destination_account']); ?></p>
                                        <p class="mt-1 text-xs text-slate-500"><?php echo e($transfer['date']); ?> · <?php echo e($transfer['description'] ?: 'Transfer'); ?></p>
                                    </div>
                                    <p class="shrink-0 text-right text-sm font-semibold text-slate-800"><?php echo e($transfer['source_amount']); ?> <?php echo e($transfer['source_currency']); ?></p>
                                </div>
                                <?php if($transfer['source_currency'] !== $transfer['destination_currency']): ?>
                                    <p class="mt-2 text-xs text-slate-600">Primit <?php echo e($transfer['destination_amount']); ?> <?php echo e($transfer['destination_currency']); ?> · Curs istoric <?php echo e($transfer['exchange_rate']); ?></p>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <li class="px-5 py-8 text-center text-sm text-slate-500">Nu există transferuri încă.</li>
                        <?php endif; ?>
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
                <a href="<?php echo e(route('notifications.index')); ?>" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Toate notificările</a>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white px-5 shadow-sm">
                <ul class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $summary['notifications']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $notification): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <li class="flex items-center justify-between gap-4 py-4">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['size-2 shrink-0 rounded-full', 'bg-indigo-500' => ! $notification['is_read'], 'bg-slate-200' => $notification['is_read']]); ?>"></span>
                                <p class="text-sm <?php echo e($notification['is_read'] ? 'text-slate-600' : 'font-semibold text-slate-900'); ?>"><?php echo e($notification['message']); ?></p>
                            </div>
                            <time class="shrink-0 text-xs text-slate-500"><?php echo e($notification['created_at']?->format('d.m.Y H:i')); ?></time>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <li class="py-8 text-center text-sm text-slate-500">Nu ai notificări încă.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </section>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4619374cef299e94fd7263111d0abc69)): ?>
<?php $attributes = $__attributesOriginal4619374cef299e94fd7263111d0abc69; ?>
<?php unset($__attributesOriginal4619374cef299e94fd7263111d0abc69); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4619374cef299e94fd7263111d0abc69)): ?>
<?php $component = $__componentOriginal4619374cef299e94fd7263111d0abc69; ?>
<?php unset($__componentOriginal4619374cef299e94fd7263111d0abc69); ?>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\Expense-Tracker\resources\views/dashboard.blade.php ENDPATH**/ ?>
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['title']));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['title']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<!DOCTYPE html>
<html lang="ro">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
        <title><?php echo e($title); ?> · Expense Tracker</title>
        <?php echo app('Illuminate\Foundation\Vite')->fonts(); ?>
        <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
    </head>
    <body class="min-h-dvh bg-slate-50 font-sans text-slate-900 antialiased">
        <div class="min-h-dvh lg:grid lg:grid-cols-[250px_1fr]">
            <aside class="border-b border-slate-200 bg-white px-5 py-4 lg:flex lg:flex-col lg:border-b-0 lg:border-r lg:px-6 lg:py-7">
                <a href="<?php echo e(route('dashboard')); ?>" class="inline-flex items-center gap-3 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-600">
                    <span class="grid size-10 place-items-center rounded-xl bg-slate-950 text-white">
                        <svg viewBox="0 0 24 24" fill="none" class="size-5" aria-hidden="true">
                            <path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H20v13H6.5A2.5 2.5 0 0 1 4 15.5v-8Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                            <path d="M4 8h16M16 12.5h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                            <circle cx="16" cy="12.5" r=".8" fill="currentColor" />
                        </svg>
                    </span>
                    <span class="text-sm font-semibold">Expense Tracker</span>
                </a>

                <nav aria-label="Navigare principală" class="mt-6 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:mt-8 lg:flex lg:flex-col">
                    <a href="<?php echo e(route('dashboard')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['flex min-w-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600', 'bg-slate-100 text-slate-950' => request()->routeIs('dashboard'), 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' => ! request()->routeIs('dashboard')]); ?>">
                        <svg viewBox="0 0 24 24" fill="none" class="size-4" aria-hidden="true"><path d="M4 13h7V4H4v9Zm0 7h7v-4H4v4Zm11 0h5V11h-5v9Zm0-16v3h5V4h-5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /></svg>
                        Prezentare
                    </a>
                    <a href="<?php echo e(route('accounts.index')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['flex min-w-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600', 'bg-slate-100 text-slate-950' => request()->routeIs('accounts.*'), 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' => ! request()->routeIs('accounts.*')]); ?>">
                        <svg viewBox="0 0 24 24" fill="none" class="size-4" aria-hidden="true"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H20v13H6.5A2.5 2.5 0 0 1 4 15.5v-8ZM4 8h16m-4.5 4.5H20" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        Conturi
                    </a>
                    <a href="<?php echo e(route('categories.index')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['flex min-w-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600', 'bg-slate-100 text-slate-950' => request()->routeIs('categories.*'), 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' => ! request()->routeIs('categories.*')]); ?>">
                        <svg viewBox="0 0 24 24" fill="none" class="size-4" aria-hidden="true"><path d="M4 5h7v7H4V5Zm9 0h7v7h-7V5ZM4 14h7v5H4v-5Zm9 0h7v5h-7v-5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /></svg>
                        Categorii
                    </a>
                    <a href="<?php echo e(route('recurring-transactions.index')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['flex min-w-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600', 'bg-slate-100 text-slate-950' => request()->routeIs('recurring-transactions.*'), 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' => ! request()->routeIs('recurring-transactions.*')]); ?>">
                        <svg viewBox="0 0 24 24" fill="none" class="size-4" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5m10-3a7 7 0 0 0-12-2L4 9m16 6-3 2a7 7 0 0 1-12-2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        Recurențe
                    </a>
                    <a href="<?php echo e(route('profile.edit')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['flex min-w-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600', 'bg-slate-100 text-slate-950' => request()->routeIs('profile.*'), 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' => ! request()->routeIs('profile.*')]); ?>">
                        <svg viewBox="0 0 24 24" fill="none" class="size-4" aria-hidden="true"><path d="M20 21a8 8 0 0 0-16 0m8-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
                        Profilul meu
                    </a>
                    <a href="<?php echo e(route('transactions.index')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['flex min-w-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600', 'bg-slate-100 text-slate-950' => request()->routeIs('transactions.*'), 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' => ! request()->routeIs('transactions.*')]); ?>">
                        <svg viewBox="0 0 24 24" fill="none" class="size-4" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8m-8 4h8m-8 4h4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        Tranzacții
                    </a>
                    <a href="<?php echo e(route('transfers.index')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['flex min-w-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600', 'bg-slate-100 text-slate-950' => request()->routeIs('transfers.*'), 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' => ! request()->routeIs('transfers.*')]); ?>">
                        <svg viewBox="0 0 24 24" fill="none" class="size-4" aria-hidden="true"><path d="M4 8h14m0 0-3-3m3 3-3 3M20 16H6m0 0 3-3m-3 3 3 3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        Transferuri
                    </a>
                    <a href="<?php echo e(route('budgets.index')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['flex min-w-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600', 'bg-slate-100 text-slate-950' => request()->routeIs('budgets.*'), 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' => ! request()->routeIs('budgets.*')]); ?>">
                        <svg viewBox="0 0 24 24" fill="none" class="size-4" aria-hidden="true"><path d="M4 19V5m0 14h16M8 15l3-4 3 2 5-7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        Bugete
                    </a>
                    <a href="<?php echo e(route('reports.index')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['flex min-w-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600', 'bg-slate-100 text-slate-950' => request()->routeIs('reports.*'), 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' => ! request()->routeIs('reports.*')]); ?>">
                        <svg viewBox="0 0 24 24" fill="none" class="size-4" aria-hidden="true"><path d="M4 19h16M7 16V9m5 7V5m5 11v-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
                        Rapoarte
                    </a>
                    <a href="<?php echo e(route('notifications.index')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['flex min-w-0 items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600', 'bg-slate-100 text-slate-950' => request()->routeIs('notifications.*'), 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' => ! request()->routeIs('notifications.*')]); ?>">
                        <span>Notificări</span>
                        <?php if($unreadNotificationCount > 0): ?>
                            <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-700"><?php echo e($unreadNotificationCount); ?></span>
                        <?php endif; ?>
                    </a>
                </nav>

                <div class="mt-auto hidden rounded-2xl bg-slate-50 p-4 lg:block">
                    <p class="text-xs font-semibold text-slate-700">Contul tău</p>
                    <p class="mt-1 truncate text-xs text-slate-500"><?php echo e(auth()->user()->email); ?></p>
                    <form method="POST" action="<?php echo e(route('logout')); ?>" class="mt-4">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="text-xs font-medium text-slate-500 transition hover:text-rose-600 focus-visible:rounded focus-visible:outline-2 focus-visible:outline-indigo-600">Deconectare</button>
                    </form>
                </div>
            </aside>

            <main class="px-5 py-8 sm:px-8 lg:px-12 lg:py-10">
                <div class="mx-auto max-w-5xl">
                    <header class="mb-8 flex items-start justify-between gap-4 border-b border-slate-200 pb-6">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-[0.16em] text-slate-500">Spațiul tău personal</p>
                            <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-950"><?php echo e($title); ?></h1>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="hidden max-w-48 truncate text-sm text-slate-500 sm:block"><?php echo e(auth()->user()->name); ?></span>
                            <span class="grid size-10 place-items-center rounded-full bg-indigo-100 text-sm font-semibold text-indigo-700" aria-label="Avatar <?php echo e(auth()->user()->name); ?>"><?php echo e(mb_strtoupper(mb_substr(auth()->user()->name, 0, 1))); ?></span>
                        </div>
                    </header>
                    <?php echo e($slot); ?>

                    <form method="POST" action="<?php echo e(route('logout')); ?>" class="mt-8 border-t border-slate-200 pt-5 lg:hidden">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="text-sm font-medium text-slate-500 hover:text-rose-600">Deconectare</button>
                    </form>
                </div>
            </main>
        </div>
    </body>
</html>
<?php /**PATH C:\xampp\htdocs\Expense-Tracker\resources\views/components/app-layout.blade.php ENDPATH**/ ?>
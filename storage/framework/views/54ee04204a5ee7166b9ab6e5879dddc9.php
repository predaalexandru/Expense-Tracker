<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['title', 'description']));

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

foreach (array_filter((['title', 'description']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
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
        <main class="grid min-h-dvh lg:grid-cols-[1.05fr_0.95fr]">
            <section class="relative hidden overflow-hidden bg-slate-950 px-12 py-10 text-white lg:flex lg:flex-col lg:justify-between xl:px-16">
                <div class="pointer-events-none absolute -right-40 -top-36 size-[34rem] rounded-full bg-indigo-500/20 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-48 -left-24 size-[30rem] rounded-full bg-cyan-400/10 blur-3xl"></div>

                <a href="<?php echo e(url('/')); ?>" class="relative z-10 inline-flex w-fit items-center gap-3 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-300">
                    <span class="grid size-11 place-items-center rounded-2xl bg-white text-slate-950 shadow-lg shadow-indigo-950/20">
                        <svg viewBox="0 0 24 24" fill="none" class="size-6" aria-hidden="true">
                            <path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H20v13H6.5A2.5 2.5 0 0 1 4 15.5v-8Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                            <path d="M4 8h16M16 12.5h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                            <circle cx="16" cy="12.5" r=".8" fill="currentColor" />
                        </svg>
                    </span>
                    <span class="text-sm font-semibold tracking-wide">Expense Tracker</span>
                </a>

                <div class="relative z-10 mx-auto w-full max-w-xl py-14">
                    <div class="mb-8 inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.06] px-3.5 py-2 text-xs font-medium tracking-wide text-slate-300">
                        <span class="size-1.5 rounded-full bg-emerald-400"></span>
                        Banii tăi, mai ușor de înțeles
                    </div>
                    <h1 class="max-w-lg text-4xl font-semibold leading-[1.12] tracking-tight xl:text-5xl">
                        <?php echo e($title === 'Creează cont' ? 'Un început mai clar pentru banii tăi.' : 'Cheltuielile tale, în ordine.'); ?>

                    </h1>
                    <p class="mt-5 max-w-md text-base leading-7 text-slate-400">
                        <?php echo e($description); ?>

                    </p>

                    <div class="mt-12 rounded-3xl border border-white/10 bg-white/[0.06] p-6 shadow-2xl shadow-black/20 backdrop-blur-sm">
                        <div class="flex items-start justify-between gap-6">
                            <div>
                                <p class="text-sm font-medium text-slate-300">O imagine mai limpede</p>
                                <p class="mt-1 text-xs text-slate-500">Un singur loc pentru contul tău</p>
                            </div>
                            <span class="rounded-full bg-emerald-400/10 px-2.5 py-1 text-xs font-medium text-emerald-300">În control</span>
                        </div>
                        <div class="mt-8 flex h-28 items-end gap-2" aria-hidden="true">
                            <span class="h-[35%] flex-1 rounded-t-lg bg-indigo-300/25"></span>
                            <span class="h-[52%] flex-1 rounded-t-lg bg-indigo-300/35"></span>
                            <span class="h-[43%] flex-1 rounded-t-lg bg-indigo-300/25"></span>
                            <span class="h-[72%] flex-1 rounded-t-lg bg-indigo-300/50"></span>
                            <span class="h-[59%] flex-1 rounded-t-lg bg-indigo-300/35"></span>
                            <span class="h-[88%] flex-1 rounded-t-lg bg-indigo-300/70"></span>
                            <span class="h-[67%] flex-1 rounded-t-lg bg-indigo-300/40"></span>
                            <span class="h-[96%] flex-1 rounded-t-lg bg-indigo-300"></span>
                        </div>
                        <div class="mt-4 flex justify-between border-t border-white/10 pt-4 text-[11px] text-slate-500">
                            <span>Sigur</span><span>Privat</span><span>Doar al tău</span>
                        </div>
                    </div>
                </div>

                <p class="relative z-10 text-xs text-slate-500">Un pas mic spre mai multă claritate.</p>
            </section>

            <section class="flex min-h-dvh flex-col px-5 py-6 sm:px-8 lg:px-12 xl:px-20">
                <div class="flex items-center justify-between lg:hidden">
                    <a href="<?php echo e(url('/')); ?>" class="inline-flex items-center gap-2.5 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-600">
                        <span class="grid size-10 place-items-center rounded-xl bg-slate-950 text-white">
                            <svg viewBox="0 0 24 24" fill="none" class="size-5" aria-hidden="true">
                                <path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H20v13H6.5A2.5 2.5 0 0 1 4 15.5v-8Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                                <path d="M4 8h16M16 12.5h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                                <circle cx="16" cy="12.5" r=".8" fill="currentColor" />
                            </svg>
                        </span>
                        <span class="text-sm font-semibold tracking-wide">Expense Tracker</span>
                    </a>
                    <span class="text-xs text-slate-500">Cont securizat</span>
                </div>

                <div class="flex flex-1 items-center justify-center py-10 lg:py-16">
                    <div class="w-full max-w-md animate-[fade-in_.45s_ease-out_both]">
                        <div class="mb-8">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-indigo-600"><?php echo e($title === 'Creează cont' ? 'Începe aici' : 'Bine ai revenit'); ?></p>
                            <h2 class="mt-3 text-3xl font-semibold tracking-tight text-slate-950"><?php echo e($title); ?></h2>
                            <p class="mt-2 text-sm leading-6 text-slate-500"><?php echo e($description); ?></p>
                        </div>
                        <?php echo e($slot); ?>

                    </div>
                </div>

                <footer class="flex items-center justify-between gap-4 text-xs text-slate-400">
                    <span>© <?php echo e(date('Y')); ?> Expense Tracker</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-emerald-500"></span>Conexiune protejată</span>
                </footer>
            </section>
        </main>
    </body>
</html>
<?php /**PATH C:\xampp\htdocs\Expense-Tracker\expense-tracker\resources\views/components/auth-layout.blade.php ENDPATH**/ ?>
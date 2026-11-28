<?php if (isset($component)) { $__componentOriginal4619374cef299e94fd7263111d0abc69 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4619374cef299e94fd7263111d0abc69 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.app-layout','data' => ['title' => 'Prezentare']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('app-layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Prezentare']); ?>
    <section class="overflow-hidden rounded-3xl bg-slate-950 p-7 text-white shadow-xl shadow-slate-950/10 sm:p-10">
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-indigo-300">Cont verificat</p>
        <h2 class="mt-4 max-w-xl text-3xl font-semibold tracking-tight sm:text-4xl">Bine ai venit, <?php echo e(auth()->user()->name); ?>.</h2>
        <p class="mt-4 max-w-lg text-sm leading-6 text-slate-300">Contul tău este pregătit. Îți poți actualiza datele și parola oricând din profil.</p>
        <a href="<?php echo e(route('profile.edit')); ?>" class="mt-7 inline-flex items-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-semibold text-slate-950 transition hover:-translate-y-0.5 hover:bg-indigo-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
            Gestionează profilul
            <svg viewBox="0 0 20 20" fill="none" class="size-4" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </a>
    </section>

    <section class="mt-6 grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02]">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Adresa confirmată</p>
            <p class="mt-2 truncate text-sm font-semibold text-slate-900"><?php echo e(auth()->user()->email); ?></p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02]">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Membru din</p>
            <p class="mt-2 text-sm font-semibold text-slate-900"><?php echo e(auth()->user()->created_at->format('d.m.Y')); ?></p>
        </div>
    </section>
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
<?php /**PATH C:\xampp\htdocs\Expense-Tracker\expense-tracker\resources\views/dashboard.blade.php ENDPATH**/ ?>
<?php if (isset($component)) { $__componentOriginal03b6c44728e100ba2673d02906458342 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal03b6c44728e100ba2673d02906458342 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.auth-layout','data' => ['title' => 'Verifică adresa de email','description' => 'Încă un pas și contul tău este pregătit.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('auth-layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Verifică adresa de email','description' => 'Încă un pas și contul tău este pregătit.']); ?>
    <?php if(session('status') === 'verification-link-sent'): ?>
        <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm leading-6 text-emerald-800">Un nou link de verificare a fost trimis la adresa ta de email.</div>
    <?php endif; ?>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.03] sm:p-6">
        <span class="grid size-12 place-items-center rounded-2xl bg-indigo-50 text-indigo-600">
            <svg viewBox="0 0 24 24" fill="none" class="size-6" aria-hidden="true"><path d="M3.5 6.5 12 13l8.5-6.5M5 19h14a1.5 1.5 0 0 0 1.5-1.5v-11A1.5 1.5 0 0 0 19 5H5a1.5 1.5 0 0 0-1.5 1.5v11A1.5 1.5 0 0 0 5 19Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </span>
        <h3 class="mt-5 text-base font-semibold text-slate-900">Verifică-ți căsuța poștală</h3>
        <p class="mt-2 text-sm leading-6 text-slate-500">Am trimis un link către <span class="font-medium text-slate-700"><?php echo e(auth()->user()->email); ?></span>. Accesează-l pentru a confirma că adresa îți aparține.</p>
        <form method="POST" action="<?php echo e(route('verification.send')); ?>" class="mt-6">
            <?php echo csrf_field(); ?>
            <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Retrimite emailul de verificare</button>
        </form>
    </div>
    <form method="POST" action="<?php echo e(route('logout')); ?>" class="mt-6 text-center">
        <?php echo csrf_field(); ?>
        <button type="submit" class="text-sm font-medium text-slate-500 hover:text-slate-800">Deconectare</button>
    </form>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal03b6c44728e100ba2673d02906458342)): ?>
<?php $attributes = $__attributesOriginal03b6c44728e100ba2673d02906458342; ?>
<?php unset($__attributesOriginal03b6c44728e100ba2673d02906458342); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal03b6c44728e100ba2673d02906458342)): ?>
<?php $component = $__componentOriginal03b6c44728e100ba2673d02906458342; ?>
<?php unset($__componentOriginal03b6c44728e100ba2673d02906458342); ?>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\Expense-Tracker\expense-tracker\resources\views/auth/verify-email.blade.php ENDPATH**/ ?>
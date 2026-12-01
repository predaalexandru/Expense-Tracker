<?php if (isset($component)) { $__componentOriginal4619374cef299e94fd7263111d0abc69 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4619374cef299e94fd7263111d0abc69 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.app-layout','data' => ['title' => 'Profilul meu']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('app-layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Profilul meu']); ?>
    <?php if(session('status') === 'profile-information-updated'): ?>
        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Datele profilului au fost actualizate.</div>
    <?php endif; ?>
    <?php if(session('status') === 'password-updated'): ?>
        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Parola a fost schimbată.</div>
    <?php endif; ?>

    <div class="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-7">
                <div class="mb-6">
                    <h2 class="text-base font-semibold text-slate-950">Date personale</h2>
                    <p class="mt-1 text-sm text-slate-500">Actualizează datele personale și preferințele financiare.</p>
                </div>
                <form method="POST" action="<?php echo e(route('user-profile-information.update')); ?>" class="space-y-5">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('PUT'); ?>
                    <?php if (isset($component)) { $__componentOriginale2be5f5f1c011e26e63e98af53354f16 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale2be5f5f1c011e26e63e98af53354f16 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.auth-field','data' => ['label' => 'Nume complet','name' => 'name','autocomplete' => 'name','value' => auth()->user()->name,'errorBag' => 'updateProfileInformation','required' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('auth-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Nume complet','name' => 'name','autocomplete' => 'name','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(auth()->user()->name),'error-bag' => 'updateProfileInformation','required' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale2be5f5f1c011e26e63e98af53354f16)): ?>
<?php $attributes = $__attributesOriginale2be5f5f1c011e26e63e98af53354f16; ?>
<?php unset($__attributesOriginale2be5f5f1c011e26e63e98af53354f16); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale2be5f5f1c011e26e63e98af53354f16)): ?>
<?php $component = $__componentOriginale2be5f5f1c011e26e63e98af53354f16; ?>
<?php unset($__componentOriginale2be5f5f1c011e26e63e98af53354f16); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginale2be5f5f1c011e26e63e98af53354f16 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale2be5f5f1c011e26e63e98af53354f16 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.auth-field','data' => ['label' => 'Adresa de email','name' => 'email','type' => 'email','autocomplete' => 'email','value' => auth()->user()->email,'errorBag' => 'updateProfileInformation','required' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('auth-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Adresa de email','name' => 'email','type' => 'email','autocomplete' => 'email','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(auth()->user()->email),'error-bag' => 'updateProfileInformation','required' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale2be5f5f1c011e26e63e98af53354f16)): ?>
<?php $attributes = $__attributesOriginale2be5f5f1c011e26e63e98af53354f16; ?>
<?php unset($__attributesOriginale2be5f5f1c011e26e63e98af53354f16); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale2be5f5f1c011e26e63e98af53354f16)): ?>
<?php $component = $__componentOriginale2be5f5f1c011e26e63e98af53354f16; ?>
<?php unset($__componentOriginale2be5f5f1c011e26e63e98af53354f16); ?>
<?php endif; ?>
                    <div class="space-y-2">
                        <label for="default_currency" class="block text-sm font-medium text-slate-700">Monedă implicită</label>
                        <select id="default_currency" name="default_currency" required class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm shadow-slate-950/[0.02] outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                            <?php $__currentLoopData = array_keys(config('currencies.supported')); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $currency): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($currency); ?>" <?php if(old('default_currency', auth()->user()->default_currency) === $currency): echo 'selected'; endif; ?>><?php echo e($currency); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <?php if($errors->getBag('updateProfileInformation')->has('default_currency')): ?>
                            <p role="alert" class="text-sm text-rose-600"><?php echo e($errors->getBag('updateProfileInformation')->first('default_currency')); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php if (isset($component)) { $__componentOriginale2be5f5f1c011e26e63e98af53354f16 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale2be5f5f1c011e26e63e98af53354f16 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.auth-field','data' => ['label' => 'Fus orar','name' => 'timezone','autocomplete' => 'off','value' => auth()->user()->timezone,'errorBag' => 'updateProfileInformation','required' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('auth-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Fus orar','name' => 'timezone','autocomplete' => 'off','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(auth()->user()->timezone),'error-bag' => 'updateProfileInformation','required' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale2be5f5f1c011e26e63e98af53354f16)): ?>
<?php $attributes = $__attributesOriginale2be5f5f1c011e26e63e98af53354f16; ?>
<?php unset($__attributesOriginale2be5f5f1c011e26e63e98af53354f16); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale2be5f5f1c011e26e63e98af53354f16)): ?>
<?php $component = $__componentOriginale2be5f5f1c011e26e63e98af53354f16; ?>
<?php unset($__componentOriginale2be5f5f1c011e26e63e98af53354f16); ?>
<?php endif; ?>
                    <div class="space-y-2">
                        <label for="locale" class="block text-sm font-medium text-slate-700">Limbă</label>
                        <select id="locale" name="locale" required class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm shadow-slate-950/[0.02] outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                            <?php $__currentLoopData = config('user_preferences.supported_locales'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $locale => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($locale); ?>" <?php if(old('locale', auth()->user()->locale) === $locale): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <?php if($errors->getBag('updateProfileInformation')->has('locale')): ?>
                            <p role="alert" class="text-sm text-rose-600"><?php echo e($errors->getBag('updateProfileInformation')->first('locale')); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php if($errors->getBag('updateProfileInformation')->any()): ?>
                        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">Verifică datele introduse și încearcă din nou.</div>
                    <?php endif; ?>
                    <?php if(! auth()->user()->hasVerifiedEmail()): ?>
                        <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-800">Adresa de email nu este verificată. Dacă o modifici, va trebui să confirmi noua adresă.</p>
                    <?php endif; ?>
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Salvează modificările</button>
                </form>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-7">
                <div class="mb-6">
                    <h2 class="text-base font-semibold text-slate-950">Schimbă parola</h2>
                    <p class="mt-1 text-sm text-slate-500">Pentru siguranță, confirmă mai întâi parola actuală.</p>
                </div>
                <form method="POST" action="<?php echo e(route('user-password.update')); ?>" class="space-y-5">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('PUT'); ?>
                    <?php if (isset($component)) { $__componentOriginale2be5f5f1c011e26e63e98af53354f16 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale2be5f5f1c011e26e63e98af53354f16 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.auth-field','data' => ['label' => 'Parola actuală','name' => 'current_password','type' => 'password','autocomplete' => 'current-password','errorBag' => 'updatePassword','required' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('auth-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Parola actuală','name' => 'current_password','type' => 'password','autocomplete' => 'current-password','error-bag' => 'updatePassword','required' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale2be5f5f1c011e26e63e98af53354f16)): ?>
<?php $attributes = $__attributesOriginale2be5f5f1c011e26e63e98af53354f16; ?>
<?php unset($__attributesOriginale2be5f5f1c011e26e63e98af53354f16); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale2be5f5f1c011e26e63e98af53354f16)): ?>
<?php $component = $__componentOriginale2be5f5f1c011e26e63e98af53354f16; ?>
<?php unset($__componentOriginale2be5f5f1c011e26e63e98af53354f16); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginale2be5f5f1c011e26e63e98af53354f16 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale2be5f5f1c011e26e63e98af53354f16 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.auth-field','data' => ['label' => 'Parola nouă','name' => 'password','type' => 'password','autocomplete' => 'new-password','errorBag' => 'updatePassword','required' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('auth-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Parola nouă','name' => 'password','type' => 'password','autocomplete' => 'new-password','error-bag' => 'updatePassword','required' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale2be5f5f1c011e26e63e98af53354f16)): ?>
<?php $attributes = $__attributesOriginale2be5f5f1c011e26e63e98af53354f16; ?>
<?php unset($__attributesOriginale2be5f5f1c011e26e63e98af53354f16); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale2be5f5f1c011e26e63e98af53354f16)): ?>
<?php $component = $__componentOriginale2be5f5f1c011e26e63e98af53354f16; ?>
<?php unset($__componentOriginale2be5f5f1c011e26e63e98af53354f16); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginale2be5f5f1c011e26e63e98af53354f16 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale2be5f5f1c011e26e63e98af53354f16 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.auth-field','data' => ['label' => 'Confirmă parola nouă','name' => 'password_confirmation','type' => 'password','autocomplete' => 'new-password','errorBag' => 'updatePassword','required' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('auth-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Confirmă parola nouă','name' => 'password_confirmation','type' => 'password','autocomplete' => 'new-password','error-bag' => 'updatePassword','required' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale2be5f5f1c011e26e63e98af53354f16)): ?>
<?php $attributes = $__attributesOriginale2be5f5f1c011e26e63e98af53354f16; ?>
<?php unset($__attributesOriginale2be5f5f1c011e26e63e98af53354f16); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale2be5f5f1c011e26e63e98af53354f16)): ?>
<?php $component = $__componentOriginale2be5f5f1c011e26e63e98af53354f16; ?>
<?php unset($__componentOriginale2be5f5f1c011e26e63e98af53354f16); ?>
<?php endif; ?>
                    <?php if($errors->getBag('updatePassword')->any()): ?>
                        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">Verifică parola actuală și datele parolei noi.</div>
                    <?php endif; ?>
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Actualizează parola</button>
                </form>
            </section>
        </div>

        <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-7">
            <h2 class="text-base font-semibold text-slate-950">Informații cont</h2>
            <p class="mt-1 text-sm text-slate-500">Detalii de bază despre contul tău.</p>
            <dl class="mt-6 divide-y divide-slate-100">
                <div class="flex items-center justify-between gap-4 py-4">
                    <dt class="text-sm text-slate-500">Stare email</dt>
                    <dd class="<?php echo \Illuminate\Support\Arr::toCssClasses(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => auth()->user()->hasVerifiedEmail(), 'bg-amber-50 text-amber-700' => ! auth()->user()->hasVerifiedEmail()]); ?>"><?php echo e(auth()->user()->hasVerifiedEmail() ? 'Verificat' : 'Neverificat'); ?></dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-4">
                    <dt class="text-sm text-slate-500">Creat</dt>
                    <dd class="text-right text-sm font-medium text-slate-800"><?php echo e(auth()->user()->created_at->format('d.m.Y')); ?></dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-4">
                    <dt class="text-sm text-slate-500">Ultima actualizare</dt>
                    <dd class="text-right text-sm font-medium text-slate-800"><?php echo e(auth()->user()->updated_at->format('d.m.Y')); ?></dd>
                </div>
            </dl>
        </aside>
    </div>
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-7">
        <div class="mb-5">
            <h2 class="text-base font-semibold text-slate-950">Preferințe notificări</h2>
            <p class="mt-1 text-sm text-slate-500">Alege ce actualizări vrei să primești în aplicație.</p>
        </div>
        <?php if(session('status') === 'notification-preferences-updated'): ?>
            <div role="status" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Preferințele notificărilor au fost actualizate.</div>
        <?php endif; ?>
        <form method="POST" action="<?php echo e(route('profile.notification-preferences.update')); ?>" class="space-y-4">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PATCH'); ?>
            <label class="flex items-start gap-3 text-sm text-slate-700">
                <input type="hidden" name="notifications_budget_enabled" value="0">
                <input type="checkbox" name="notifications_budget_enabled" value="1" <?php if(auth()->user()->notifications_budget_enabled): echo 'checked'; endif; ?> class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span><span class="block font-medium text-slate-900">Alerte de buget</span><span class="text-slate-500">Avertizare la 80% și notificare la depășire.</span></span>
            </label>
            <label class="flex items-start gap-3 text-sm text-slate-700">
                <input type="hidden" name="notifications_recurring_enabled" value="0">
                <input type="checkbox" name="notifications_recurring_enabled" value="1" <?php if(auth()->user()->notifications_recurring_enabled): echo 'checked'; endif; ?> class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span><span class="block font-medium text-slate-900">Tranzacții recurente generate</span><span class="text-slate-500">Rezumat după procesarea aparițiilor scadente.</span></span>
            </label>
            <?php $__errorArgs = ['notifications_budget_enabled'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p role="alert" class="text-sm text-rose-600"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            <?php $__errorArgs = ['notifications_recurring_enabled'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p role="alert" class="text-sm text-rose-600"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Salvează preferințele</button>
        </form>
    </section>
    <section class="mt-6 rounded-2xl border border-rose-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-7">
        <div class="mb-5">
            <h2 class="text-base font-semibold text-rose-800">Ștergerea contului</h2>
            <p class="mt-1 text-sm text-slate-600">Ștergerea este definitivă și elimină datele financiare, notificările și sesiunile asociate contului.</p>
        </div>
        <form method="POST" action="<?php echo e(route('profile.destroy')); ?>" class="space-y-4">
            <?php echo csrf_field(); ?>
            <?php echo method_field('DELETE'); ?>
            <?php if (isset($component)) { $__componentOriginale2be5f5f1c011e26e63e98af53354f16 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale2be5f5f1c011e26e63e98af53354f16 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.auth-field','data' => ['label' => 'Parola curentă','name' => 'current_password','type' => 'password','autocomplete' => 'current-password','errorBag' => 'default','required' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('auth-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Parola curentă','name' => 'current_password','type' => 'password','autocomplete' => 'current-password','error-bag' => 'default','required' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale2be5f5f1c011e26e63e98af53354f16)): ?>
<?php $attributes = $__attributesOriginale2be5f5f1c011e26e63e98af53354f16; ?>
<?php unset($__attributesOriginale2be5f5f1c011e26e63e98af53354f16); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale2be5f5f1c011e26e63e98af53354f16)): ?>
<?php $component = $__componentOriginale2be5f5f1c011e26e63e98af53354f16; ?>
<?php unset($__componentOriginale2be5f5f1c011e26e63e98af53354f16); ?>
<?php endif; ?>
            <label class="flex items-start gap-3 text-sm text-slate-700">
                <input type="checkbox" name="confirm_deletion" value="1" required class="mt-0.5 rounded border-rose-300 text-rose-700 focus:ring-rose-500">
                <span>Confirm că doresc ștergerea definitivă a contului și a tuturor datelor asociate.</span>
            </label>
            <?php $__errorArgs = ['confirm_deletion'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                <p role="alert" class="text-sm text-rose-600"><?php echo e($message); ?></p>
            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-rose-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-rose-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-700">Șterge contul definitiv</button>
        </form>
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
<?php /**PATH C:\xampp\htdocs\Expense-Tracker\resources\views/profile.blade.php ENDPATH**/ ?>
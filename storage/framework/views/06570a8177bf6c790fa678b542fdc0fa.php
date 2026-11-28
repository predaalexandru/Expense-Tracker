<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'label',
    'name',
    'type' => 'text',
    'autocomplete' => null,
    'placeholder' => '',
    'value' => null,
    'errorBag' => 'default',
    'required' => false,
]));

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

foreach (array_filter(([
    'label',
    'name',
    'type' => 'text',
    'autocomplete' => null,
    'placeholder' => '',
    'value' => null,
    'errorBag' => 'default',
    'required' => false,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $fieldId = str_replace(['[', ']'], ['-', ''], $name);
    $fieldError = $errors->getBag($errorBag)->first($name);
?>

<div class="space-y-2">
    <label for="<?php echo e($fieldId); ?>" class="block text-sm font-medium text-slate-700"><?php echo e($label); ?></label>
    <div <?php if($type === 'password'): ?> x-data="{ visible: false }" class="relative" <?php endif; ?>>
        <input
            id="<?php echo e($fieldId); ?>"
            name="<?php echo e($name); ?>"
            type="<?php echo e($type); ?>"
            <?php if($type === 'password'): ?> x-bind:type="visible ? 'text' : 'password'" <?php endif; ?>
            <?php if($autocomplete): ?> autocomplete="<?php echo e($autocomplete); ?>" <?php endif; ?>
            <?php if($required): ?> required <?php endif; ?>
            <?php if($type !== 'password'): ?> value="<?php echo e(old($name, $value)); ?>" <?php endif; ?>
            <?php if($fieldError): ?> aria-invalid="true" aria-describedby="<?php echo e($fieldId); ?>-error" <?php endif; ?>
            placeholder="<?php echo e($placeholder); ?>"
            <?php echo e($attributes->merge(['class' => 'block w-full rounded-xl border bg-white px-4 py-3 text-sm text-slate-900 shadow-sm shadow-slate-950/[0.02] outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 '.($fieldError ? 'border-rose-300' : 'border-slate-200').($type === 'password' ? ' pr-12' : '')])); ?>

        >
        <?php if($type === 'password'): ?>
            <button type="button" x-cloak x-on:click="visible = ! visible" :aria-pressed="visible" :aria-label="visible ? 'Ascunde parola' : 'Afișează parola'" class="absolute inset-y-0 right-3 my-auto grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-indigo-600">
                <svg x-show="! visible" viewBox="0 0 24 24" fill="none" class="size-4" aria-hidden="true"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.6" /><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.6" /></svg>
                <svg x-show="visible" x-cloak viewBox="0 0 24 24" fill="none" class="size-4" aria-hidden="true"><path d="m3 3 18 18M10.6 10.7a2 2 0 0 0 2.7 2.7M9.9 5.9A9.8 9.8 0 0 1 12 5.7c6.2 0 9.5 6.3 9.5 6.3a15 15 0 0 1-3.1 3.8M6.2 6.3C3.8 8 2.5 12 2.5 12s3.3 6 9.5 6c.8 0 1.6-.1 2.3-.3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </button>
        <?php endif; ?>
    </div>
    <?php if($fieldError): ?>
        <p id="<?php echo e($fieldId); ?>-error" role="alert" class="text-sm text-rose-600"><?php echo e($fieldError); ?></p>
    <?php endif; ?>
</div>
<?php /**PATH C:\xampp\htdocs\Expense-Tracker\expense-tracker\resources\views/components/auth-field.blade.php ENDPATH**/ ?>
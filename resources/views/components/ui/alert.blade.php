@props([
    'variant' => 'info',
])

@php
    $variantClasses = match ($variant) {
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'error' => 'border-rose-200 bg-rose-50 text-rose-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-900',
        default => 'border-indigo-200 bg-indigo-50 text-indigo-900',
    };
    $role = $variant === 'error' ? 'alert' : 'status';
@endphp

<div role="{{ $role }}" {{ $attributes->class(['rounded-xl border px-4 py-3 text-sm leading-6', $variantClasses]) }}>
    {{ $slot }}
</div>

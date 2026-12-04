@props([
    'variant' => 'neutral',
    'size' => 'md',
])

@php
    $variantClasses = match ($variant) {
        'success' => 'bg-emerald-50 text-emerald-700',
        'danger' => 'bg-rose-100 text-rose-800',
        'warning' => 'bg-amber-100 text-amber-800',
        'info' => 'bg-indigo-50 text-indigo-700',
        default => 'bg-slate-100 text-slate-600',
    };
    $sizeClasses = $size === 'sm' ? 'px-2 py-0.5 text-xs' : 'px-2.5 py-1 text-xs';
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-full font-semibold', $variantClasses, $sizeClasses]) }}>{{ $slot }}</span>

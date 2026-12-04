@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $baseClasses = 'inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-indigo-500/25 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50';
    $variantClasses = match ($variant) {
        'secondary' => 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
        'danger' => 'bg-rose-700 text-white hover:bg-rose-800 focus-visible:ring-rose-500/25',
        'success' => 'bg-emerald-700 text-white hover:bg-emerald-800 focus-visible:ring-emerald-500/25',
        default => 'bg-slate-950 text-white hover:bg-slate-800',
    };
    $sizeClasses = match ($size) {
        'sm' => 'px-3 py-2 text-sm',
        'lg' => 'px-6 py-3.5 text-base',
        default => 'px-5 py-3 text-sm',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class([$baseClasses, $variantClasses, $sizeClasses]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class([$baseClasses, $variantClasses, $sizeClasses]) }}>{{ $slot }}</button>
@endif

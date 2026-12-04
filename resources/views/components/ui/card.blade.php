@props([
    'href' => null,
    'padding' => 'md',
])

@php
    $baseClasses = 'rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-950/[0.02]';
    $paddingClasses = match ($padding) {
        'none' => '',
        'sm' => 'p-4 sm:p-5',
        'lg' => 'p-6 sm:p-8',
        default => 'p-5 sm:p-7',
    };
    $interactiveClasses = $href
        ? 'block transition hover:border-indigo-200 hover:shadow-md focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-indigo-500/25 focus-visible:ring-offset-2'
        : '';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class([$baseClasses, $paddingClasses, $interactiveClasses]) }}>{{ $slot }}</a>
@else
    <section {{ $attributes->class([$baseClasses, $paddingClasses]) }}>{{ $slot }}</section>
@endif

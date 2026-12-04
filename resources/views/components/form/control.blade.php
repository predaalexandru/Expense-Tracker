@props([
    'label',
    'name',
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'errorBag' => 'default',
    'required' => false,
    'rows' => 3,
    'id' => null,
])

@php
    $fieldId = $id ?? str_replace(['[', ']'], ['-', ''], $name);
    $fieldError = $errors->getBag($errorBag)->first($name);
    $describedBy = collect([$hint ? $fieldId.'-hint' : null, $fieldError ? $fieldId.'-error' : null])
        ->filter()
        ->implode(' ');
    $controlClasses = 'block w-full rounded-xl border bg-white px-4 py-3 text-sm text-slate-900 shadow-sm shadow-slate-950/[0.02] outline-none transition placeholder:text-slate-400 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-indigo-500/15 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500 '.($fieldError ? 'border-rose-300 focus-visible:border-rose-500 focus-visible:ring-rose-500/15' : 'border-slate-200 focus-visible:border-indigo-500');
@endphp

<div class="space-y-2">
    <label for="{{ $fieldId }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>

    @if ($hint)
        <p id="{{ $fieldId }}-hint" class="text-xs leading-5 text-slate-500">{{ $hint }}</p>
    @endif

    @if ($type === 'select')
        <select
            id="{{ $fieldId }}"
            name="{{ $name }}"
            @if ($required) required @endif
            @if ($fieldError) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->class([$controlClasses]) }}
        >{{ $slot }}</select>
    @elseif ($type === 'textarea')
        <textarea
            id="{{ $fieldId }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            @if ($required) required @endif
            @if ($fieldError) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->class([$controlClasses]) }}
        >{{ old($name, $value) }}</textarea>
    @else
        <input
            id="{{ $fieldId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($required) required @endif
            value="{{ old($name, $value) }}"
            @if ($fieldError) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->class([$controlClasses]) }}
        >
    @endif

    <x-form.error :id="$fieldError ? $fieldId.'-error' : null" :message="$fieldError" />
</div>

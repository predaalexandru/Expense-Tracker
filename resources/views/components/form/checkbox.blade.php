@props([
    'label',
    'name',
    'value' => '1',
    'checked' => false,
    'falseValue' => null,
    'hint' => null,
    'errorBag' => 'default',
    'id' => null,
])

@php
    $fieldId = $id ?? str_replace(['[', ']'], ['-', ''], $name);
    $fieldError = $errors->getBag($errorBag)->first($name);
    $describedBy = collect([$hint ? $fieldId.'-hint' : null, $fieldError ? $fieldId.'-error' : null])
        ->filter()
        ->implode(' ');
    $isChecked = (string) old($name, $checked ? $value : $falseValue) === (string) $value;
@endphp

<div class="space-y-2">
    @if ($falseValue !== null)
        <input type="hidden" name="{{ $name }}" value="{{ $falseValue }}">
    @endif

    <label for="{{ $fieldId }}" class="flex items-start gap-3 text-sm text-slate-700">
        <input
            id="{{ $fieldId }}"
            type="checkbox"
            name="{{ $name }}"
            value="{{ $value }}"
            @checked($isChecked)
            @if ($fieldError) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->class(['mt-0.5 size-4 rounded border-slate-300 text-indigo-600 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-indigo-500/20']) }}
        >
        <span>{{ $label }}</span>
    </label>

    @if ($hint)
        <p id="{{ $fieldId }}-hint" class="pl-7 text-xs leading-5 text-slate-500">{{ $hint }}</p>
    @endif

    <x-form.error :id="$fieldError ? $fieldId.'-error' : null" :message="$fieldError" />
</div>

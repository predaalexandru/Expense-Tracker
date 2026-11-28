@props([
    'label',
    'name',
    'type' => 'text',
    'autocomplete' => null,
    'placeholder' => '',
    'value' => null,
    'errorBag' => 'default',
    'required' => false,
])

@php
    $fieldId = str_replace(['[', ']'], ['-', ''], $name);
    $fieldError = $errors->getBag($errorBag)->first($name);
@endphp

<div class="space-y-2">
    <label for="{{ $fieldId }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
    <div @if ($type === 'password') x-data="{ visible: false }" class="relative" @endif>
        <input
            id="{{ $fieldId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($type === 'password') x-bind:type="visible ? 'text' : 'password'" @endif
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if ($required) required @endif
            @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
            @if ($fieldError) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @endif
            placeholder="{{ $placeholder }}"
            {{ $attributes->merge(['class' => 'block w-full rounded-xl border bg-white px-4 py-3 text-sm text-slate-900 shadow-sm shadow-slate-950/[0.02] outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 '.($fieldError ? 'border-rose-300' : 'border-slate-200').($type === 'password' ? ' pr-12' : '')]) }}
        >
        @if ($type === 'password')
            <button type="button" x-cloak x-on:click="visible = ! visible" :aria-pressed="visible" :aria-label="visible ? 'Ascunde parola' : 'Afișează parola'" class="absolute inset-y-0 right-3 my-auto grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-indigo-600">
                <svg x-show="! visible" viewBox="0 0 24 24" fill="none" class="size-4" aria-hidden="true"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.6" /><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.6" /></svg>
                <svg x-show="visible" x-cloak viewBox="0 0 24 24" fill="none" class="size-4" aria-hidden="true"><path d="m3 3 18 18M10.6 10.7a2 2 0 0 0 2.7 2.7M9.9 5.9A9.8 9.8 0 0 1 12 5.7c6.2 0 9.5 6.3 9.5 6.3a15 15 0 0 1-3.1 3.8M6.2 6.3C3.8 8 2.5 12 2.5 12s3.3 6 9.5 6c.8 0 1.6-.1 2.3-.3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </button>
        @endif
    </div>
    @if ($fieldError)
        <p id="{{ $fieldId }}-error" role="alert" class="text-sm text-rose-600">{{ $fieldError }}</p>
    @endif
</div>

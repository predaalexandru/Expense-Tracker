@props([
    'message' => null,
    'id' => null,
])

@if ($message)
    <p @if ($id) id="{{ $id }}" @endif role="alert" {{ $attributes->class(['text-sm text-rose-700']) }}>{{ $message }}</p>
@endif

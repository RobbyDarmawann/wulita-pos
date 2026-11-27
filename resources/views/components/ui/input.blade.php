@props([
    'label',
    'name',
    'id' => null,
    'type' => 'text',
    'help' => null,
])

@php
    $id = $id ?? $name;
    $error = $errors->first($name);
    $describedBy = trim(($help ? $id . '-help ' : '') . ($error ? $id . '-error' : ''));
@endphp

<div class="flex flex-col gap-1">
    <label for="{{ $id }}" class="text-sm font-medium text-wulita-dark">{{ $label }}</label>
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->class([
            'h-11 w-full rounded-lg border bg-wulita-surface px-3 text-sm text-wulita-dark',
            'placeholder:text-wulita-text-secondary',
            'border-wulita-text-secondary' => ! $error,
            'border-wulita-danger' => $error,
        ]) }}
    >
    @if ($help)
        <p id="{{ $id }}-help" class="text-xs text-wulita-text-secondary">{{ $help }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="text-sm text-wulita-danger">{{ $error }}</p>
    @endif
</div>

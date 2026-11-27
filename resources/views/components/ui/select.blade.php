@props([
    'label',
    'name',
    'id' => null,
    'options' => [],
    'placeholder' => 'Pilih...',
    'help' => null,
])

@php
    $id = $id ?? $name;
    $error = $errors->first($name);
    $describedBy = trim(($help ? $id . '-help ' : '') . ($error ? $id . '-error' : ''));
@endphp

<div class="flex flex-col gap-1">
    <label for="{{ $id }}" class="text-sm font-medium text-wulita-dark">{{ $label }}</label>
    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->class([
            'h-11 w-full rounded-lg border bg-wulita-surface px-3 text-sm text-wulita-dark',
            'border-wulita-text-secondary' => ! $error,
            'border-wulita-danger' => $error,
        ]) }}
    >
        <option value="">{{ $placeholder }}</option>
        @foreach ($options as $value => $optionLabel)
            <option value="{{ $value }}">{{ $optionLabel }}</option>
        @endforeach
    </select>
    @if ($help)
        <p id="{{ $id }}-help" class="text-xs text-wulita-text-secondary">{{ $help }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="text-sm text-wulita-danger">{{ $error }}</p>
    @endif
</div>

@props([
    'label',
    'name',
    'id' => null,
    'type' => 'text',
    'help' => null,
    'compact' => false,
    'inline' => false,
    'dense' => false,
])

@php
    $id = $id ?? $name;
    $error = $errors->first($name);
    $describedBy = trim(($help ? $id . '-help ' : '') . ($error ? $id . '-error' : ''));
    $isFile = $type === 'file';
    $labelClass = match (true) {
        $dense => 'text-xs font-medium leading-4 text-wulita-dark',
        $compact => 'text-xs font-medium text-wulita-dark',
        default => 'text-sm font-medium text-wulita-dark',
    };
    $heightClass = match (true) {
        $dense => 'h-8',
        $compact => 'h-11 xl:pointer-fine:h-10',
        default => 'h-11',
    };
@endphp

<div class="flex flex-col gap-1">
    <div @class([
        'flex flex-col gap-1' => ! $inline,
        'flex items-center gap-2' => $inline,
    ])>
        <label for="{{ $id }}" @class([$labelClass, 'shrink-0' => $inline])>{{ $label }}</label>
        {{ $before ?? '' }}
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($error) aria-invalid="true" @endif
            {{ $attributes->class([
                'text-sm text-wulita-dark file:mr-3 file:rounded-lg file:border-0' => $isFile,
                'file:bg-wulita-primary-soft file:px-3 file:py-2 file:text-sm file:font-medium' => $isFile,
                'file:text-wulita-primary-active' => $isFile,
                "{$heightClass} rounded-lg border bg-wulita-surface-field" => ! $isFile,
                'w-full' => ! $isFile && ! $inline,
                'min-w-0 flex-1' => ! $isFile && $inline,
                'px-3 text-sm text-wulita-dark placeholder:text-wulita-text-secondary' => ! $isFile,
                'border-wulita-border-strong hover:border-wulita-primary' => ! $isFile && ! $error,
                'border-wulita-danger' => ! $isFile && $error,
            ]) }}
        >
    </div>
    @if ($help)
        <p id="{{ $id }}-help" class="text-xs text-wulita-text-secondary">{{ $help }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="text-sm text-wulita-danger">{{ $error }}</p>
    @endif
</div>

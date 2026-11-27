@props(['variant' => 'info'])

@php
    $styles = [
        'success' => 'border-wulita-success bg-wulita-success-soft text-wulita-dark',
        'warning' => 'border-wulita-warning bg-wulita-primary-soft text-wulita-primary-active',
        'danger' => 'border-wulita-danger bg-wulita-danger-soft text-wulita-danger',
        'info' => 'border-wulita-text-secondary bg-wulita-surface-warm text-wulita-text-secondary',
    ];
    $icons = [
        'success' => ['check-circle', 'text-wulita-success'],
        'warning' => ['exclamation-triangle', 'text-wulita-primary-active'],
        'danger' => ['x-circle', 'text-wulita-danger'],
        'info' => ['information-circle', 'text-wulita-text-secondary'],
    ];
    $role = in_array($variant, ['warning', 'danger'], true) ? 'alert' : 'status';
@endphp

<div
    role="{{ $role }}"
    {{ $attributes->class(['flex items-start gap-3 rounded-lg border px-4 py-3 text-sm', $styles[$variant]]) }}
>
    <x-dynamic-component
        :component="'ui.icons.' . $icons[$variant][0]"
        :class="'size-5 shrink-0 ' . $icons[$variant][1]"
    />
    <div class="min-w-0">{{ $slot }}</div>
</div>

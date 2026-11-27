@props([
    'value' => null,
    'variant' => null,
])

@php
    // Nilai lencana berasal dari Enum (label + varian); varian manual hanya cadangan status.
    $variant = $value?->badgeVariant() ?? $variant ?? 'info';
    $styles = [
        'success' => 'border-wulita-success bg-wulita-success-soft text-wulita-dark',
        'warning' => 'border-wulita-warning bg-wulita-primary-soft text-wulita-primary-active',
        'danger' => 'border-wulita-danger bg-wulita-danger-soft text-wulita-danger',
        'info' => 'border-wulita-text-secondary bg-wulita-surface-warm text-wulita-text-secondary',
        'bronze' => 'border-wulita-primary bg-wulita-primary-soft text-wulita-primary',
        'silver' => 'border-wulita-text-secondary bg-wulita-silver-soft text-wulita-text-secondary',
        'gold' => 'border-wulita-warning bg-wulita-primary-soft text-wulita-primary-active',
    ];
@endphp

<span
    {{ $attributes->class(['inline-flex items-center rounded-lg border px-2 text-xs font-medium', $styles[$variant]]) }}
>
    {{ $value?->label() ?? $slot }}
</span>

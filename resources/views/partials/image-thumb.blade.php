@props([
    'src' => null,
    'alt' => '',
    'size' => 'md',
    'eager' => false,
])

@php
    $isWideTile = in_array($size, ['card', 'cashier'], true);
    $sizes = [
        'sm' => 'h-10 w-10',
        'md' => 'h-16 w-16',
        'lg' => 'h-24 w-24',
        'card' => 'aspect-4/3 w-full border border-wulita-border',
        'cashier' => $src
            ? 'h-14 w-full border border-wulita-border'
            : 'h-12 w-full border border-wulita-border',
    ];
@endphp

{{-- span (bukan div) agar sah dipakai di dalam elemen tombol kartu produk kasir. --}}
<span @class([
    'flex shrink-0 items-center justify-center overflow-hidden rounded-lg bg-wulita-bg',
    $sizes[$size],
])>
    @if ($src)
        <img
            src="{{ $src }}"
            alt="{{ $alt }}"
            width="{{ $isWideTile ? 240 : 96 }}"
            height="{{ $isWideTile ? 180 : 96 }}"
            loading="{{ $eager ? 'eager' : 'lazy' }}"
            decoding="async"
            @class([
                'h-full w-full object-cover',
                'aspect-4/3' => $isWideTile,
                'aspect-square' => ! $isWideTile,
            ])
        >
    @else
        <x-ui.icons.photo @class([
            'text-wulita-text-secondary',
            'size-5' => in_array($size, ['sm', 'cashier'], true),
            'size-6' => ! in_array($size, ['sm', 'cashier'], true),
        ]) />
    @endif
</span>

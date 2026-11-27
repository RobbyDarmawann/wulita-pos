@props([
    'src' => null,
    'alt' => '',
    'size' => 'md',
])

@php
    $sizes = [
        'sm' => 'h-10 w-10',
        'md' => 'h-16 w-16',
        'lg' => 'h-24 w-24',
        'card' => 'aspect-square w-full border border-wulita-border',
    ];
@endphp

<div @class([
    'flex shrink-0 items-center justify-center overflow-hidden rounded-lg bg-wulita-bg',
    $sizes[$size],
])>
    @if ($src)
        <img
            src="{{ $src }}"
            alt="{{ $alt }}"
            width="96"
            height="96"
            loading="lazy"
            decoding="async"
            class="aspect-square h-full w-full object-cover"
        >
    @else
        <x-ui.icons.photo class="size-5 text-wulita-text-secondary" />
    @endif
</div>

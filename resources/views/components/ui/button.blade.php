@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'target' => null,
    'busy' => null,
])

@php
    $variants = [
        'primary' => [
            'bg-wulita-primary text-wulita-surface',
            'hover:bg-wulita-primary-hover active:bg-wulita-primary-active',
        ],
        'secondary' => [
            'border border-wulita-border-strong bg-wulita-surface text-wulita-primary-hover',
            'hover:border-wulita-primary hover:bg-wulita-primary-soft hover:text-wulita-primary-active',
        ],
        'ghost' => ['text-wulita-dark', 'hover:bg-wulita-primary-soft'],
        'danger' => ['bg-wulita-danger text-wulita-surface', 'hover:bg-wulita-danger/90 active:bg-wulita-danger/80'],
        'tile' => [
            'border border-wulita-border bg-wulita-surface text-wulita-dark',
            'hover:border-wulita-primary hover:bg-wulita-primary-softer',
        ],
    ];
    // Ukuran md 40px hanya di laptop berpenunjuk halus; tablet & HP tetap 44px (R7).
    // 'xs'/'xs-icon' (32px) khusus pengecualian kepadatan panel kanan kasir (Prompt 11I).
    // 'tile' = kartu produk kasir; seluruh kartu menjadi target klik ≥ 44px (S8).
    $sizes = [
        'xs' => 'inline-flex items-center justify-center gap-1 rounded-lg min-w-8 h-8 px-2 text-xs',
        'xs-icon' => 'inline-flex items-center justify-center rounded-lg min-w-8 h-8 w-8 px-0 text-xs',
        'md' => implode(' ', [
            'inline-flex items-center justify-center gap-2 rounded-lg',
            'min-w-11 h-11 px-4 text-sm xl:pointer-fine:h-10',
        ]),
        'lg' => 'inline-flex items-center justify-center gap-2 rounded-lg min-w-11 h-11 px-5 text-sm',
        'icon' => 'inline-flex items-center justify-center gap-2 rounded-lg min-w-11 h-11 w-11 px-0 text-sm',
        'tile' => implode(' ', [
            'flex h-full w-full flex-col items-stretch justify-between',
            'min-w-11 gap-1 rounded-xl p-2 text-left text-sm',
        ]),
    ];
    $classes = implode(' ', [
        'font-medium disabled:cursor-not-allowed disabled:opacity-60',
        ...$variants[$variant],
        $sizes[$size],
    ]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button
        type="{{ $type }}"
        @if ($target) wire:loading.attr="disabled" wire:target="{{ $target }}" @endif
        @if ($busy) x-bind:disabled="{{ $busy }}" @endif
        {{ $attributes->class($classes) }}
    >
        @if ($target)
            <span wire:loading.remove wire:target="{{ $target }}" class="inline-flex items-center gap-2">
                {{ $slot }}
            </span>
            <span wire:loading.flex wire:target="{{ $target }}" class="items-center gap-2">
                <x-ui.icons.arrow-path class="size-5 animate-spin" />
                Memproses…
            </span>
        @elseif ($busy)
            <span x-show="!({{ $busy }})" class="inline-flex items-center gap-2">{{ $slot }}</span>
            <template x-if="{{ $busy }}">
                <span class="inline-flex items-center gap-2">
                    <x-ui.icons.arrow-path class="size-5 animate-spin" />
                    Memproses…
                </span>
            </template>
        @else
            {{ $slot }}
        @endif
    </button>
@endif

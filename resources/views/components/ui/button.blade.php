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
            'border border-wulita-primary bg-wulita-surface text-wulita-primary-hover',
            'hover:bg-wulita-primary-soft hover:text-wulita-primary-active',
        ],
        'ghost' => ['text-wulita-dark', 'hover:bg-wulita-primary-soft'],
        'danger' => ['bg-wulita-danger text-wulita-surface', 'hover:bg-wulita-danger/90 active:bg-wulita-danger/80'],
    ];
    // Ukuran md 40px hanya di laptop berpenunjuk halus; tablet & HP tetap 44px (R7).
    $sizes = ['md' => 'h-11 px-4 xl:pointer-fine:h-10', 'lg' => 'h-11 px-5'];
    $classes = implode(' ', [
        'inline-flex min-w-11 items-center justify-center gap-2 rounded-lg text-sm font-medium',
        'disabled:cursor-not-allowed disabled:opacity-60',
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

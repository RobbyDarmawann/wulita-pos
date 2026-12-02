@props([
    'name',
    'title',
    'confirmLabel',
    'confirmAction' => null,
    'variant' => 'danger',
    'cancelLabel' => 'Batal',
])

{{-- Buka dengan $dispatch('open-confirm-modal', { name: '...' }); <dialog> asli menjebak fokus & Esc menutup. --}}
<dialog
    x-data
    x-on:open-confirm-modal.window="if ($event.detail.name === @js($name)) $el.showModal()"
    x-on:close-confirm-modal.window="$el.close()"
    aria-labelledby="{{ $name }}-title"
    {{ $attributes->class([
        'm-auto mb-0 w-full max-w-full rounded-t-xl border border-wulita-border bg-wulita-surface p-6',
        'text-wulita-dark shadow-wulita backdrop:bg-wulita-dark/40 md:mb-auto md:max-w-md md:rounded-xl',
    ]) }}
>
    <div class="flex flex-col gap-4">
        <h2 id="{{ $name }}-title" class="text-base font-semibold text-wulita-dark">{{ $title }}</h2>
        <div class="text-sm text-wulita-dark">{{ $slot }}</div>
        <div class="flex flex-col-reverse gap-3 md:flex-row md:justify-end">
            @if (filled($cancelLabel))
                <x-ui.button variant="ghost" x-on:click="$el.closest('dialog').close()">
                    {{ $cancelLabel }}
                </x-ui.button>
            @endif
            @isset($confirm)
                {{ $confirm }}
            @else
                <x-ui.button :variant="$variant" wire:click="{{ $confirmAction }}" :target="$confirmAction">
                    {{ $confirmLabel }}
                </x-ui.button>
            @endisset
        </div>
    </div>
</dialog>

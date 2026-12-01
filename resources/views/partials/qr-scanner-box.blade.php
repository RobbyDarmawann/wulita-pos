@props([
    'buttonLabel',
    'actionName',
    'manualInputId',
    'readerId',
    'buttonSize' => 'lg',
    'secondaryAction' => null,
    'secondaryLabel' => null,
])

<div x-data="wulitaQrScanner(@js([$actionName, $manualInputId, $readerId]))" class="flex flex-col gap-2">
    <div class="flex flex-wrap items-center gap-2">
        <x-ui.button
            variant="secondary"
            :size="$buttonSize"
            @class([
                'w-full' => $secondaryAction === null,
                'flex-1 px-3 text-xs' => $secondaryAction !== null,
            ])
            x-on:click="toggleScanner()"
        >
            <x-ui.icons.qr-code class="size-4.5 shrink-0" />
            <span x-text="isOpen ? 'Tutup Pemindai QR' : @js($buttonLabel)">{{ $buttonLabel }}</span>
        </x-ui.button>

        @if ($secondaryAction && $secondaryLabel)
            <x-ui.button
                variant="ghost"
                :size="$buttonSize"
                class="px-3 text-xs"
                wire:click="{{ $secondaryAction }}"
                :target="$secondaryAction"
            >
                {{ $secondaryLabel }}
            </x-ui.button>
        @endif
    </div>

    <div hidden x-bind:hidden="errorMessage === ''">
        <x-ui.alert variant="warning">
            <span class="break-words" x-text="errorMessage"></span>
        </x-ui.alert>
    </div>

    <div
        hidden
        x-bind:hidden="!isOpen"
        class="flex flex-col gap-2 rounded-lg border border-wulita-border bg-wulita-surface p-3"
    >
        <p x-show="isStarting" class="text-xs text-wulita-text-secondary">
            Menyiapkan kamera… Arahkan kode QR ke dalam kotak pemindai.
        </p>
        <div
            wire:ignore
            id="{{ $readerId }}"
            class="mx-auto w-full max-w-xs overflow-hidden rounded-lg bg-wulita-surface"
        ></div>
    </div>
</div>

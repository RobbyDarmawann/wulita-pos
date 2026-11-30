@props(['redemption'])

@php
    $member = $redemption->member;
    $product = $redemption->product;
    $variant = $redemption->variant;
    $currentStock = $variant ? $variant->stock : $product->stock;
    $remainingPoints = $member->points_balance - $redemption->points_spent;
@endphp

<x-ui.card class="flex flex-col gap-5">
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-wulita-border pb-4">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-wulita-text-secondary">
                Konfirmasi Penukaran Poin
            </p>
            <h2 class="text-xl font-semibold text-wulita-dark">{{ $redemption->code }}</h2>
        </div>
        <x-ui.badge :value="$redemption->status" />
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div class="flex flex-col gap-2 rounded-lg border border-wulita-border bg-wulita-surface-warm p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-wulita-text-secondary">Member</p>
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="break-words text-base font-semibold text-wulita-dark">{{ $member->name }}</p>
                    <p class="text-xs text-wulita-text-secondary">{{ $member->phone }}</p>
                </div>
                <x-ui.badge :value="$member->level" class="shrink-0" />
            </div>
            <div class="mt-2 border-t border-wulita-border pt-2">
                <p class="text-xs text-wulita-text-secondary">Saldo Poin Saat Ini</p>
                <p class="whitespace-nowrap text-xl font-semibold text-wulita-dark">
                    {{ $member->points_balance }} poin
                </p>
            </div>
        </div>

        <div class="flex flex-col gap-3 rounded-lg border border-wulita-border bg-wulita-surface-warm p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-wulita-text-secondary">
                Produk Ditukar
            </p>
            <div class="flex items-start gap-3">
                @include('partials.image-thumb', [
                    'src' => $product->thumbnailUrl(),
                    'alt' => $product->name,
                    'size' => 'md',
                    'eager' => true,
                ])
                <div class="min-w-0 flex-1">
                    <p class="break-words text-base font-semibold text-wulita-dark">
                        {{ $product->name }}
                    </p>
                    @if ($variant)
                        <p class="text-xs font-medium text-wulita-text-secondary">
                            Varian: {{ $variant->name }}
                        </p>
                    @endif
                    <p class="mt-1 text-xs text-wulita-text-secondary">
                        Stok tersedia: {{ $currentStock }} · Syarat min. {{ $product->min_level->label() }}
                    </p>
                </div>
            </div>
            <div class="mt-auto border-t border-wulita-border pt-2">
                <p class="text-xs text-wulita-text-secondary">Harga Poin</p>
                <p class="whitespace-nowrap text-xl font-semibold text-wulita-dark">
                    {{ $redemption->points_spent }} poin
                </p>
            </div>
        </div>
    </div>

    <div class="flex flex-col gap-3 border-t border-wulita-border pt-4 md:flex-row md:justify-between">
        <p class="text-sm text-wulita-text-secondary">
            @if ($remainingPoints >= 0)
                Sisa saldo sesudah diproses: <strong class="text-wulita-dark">{{ $remainingPoints }} poin</strong>.
            @else
                <span class="font-medium text-wulita-danger">
                    Saldo poin member saat ini kurang dari harga poin voucher.
                </span>
            @endif
        </p>
        <div class="flex flex-col gap-3 md:flex-row">
            <x-ui.button
                variant="ghost"
                size="lg"
                wire:click="clearActiveRedemption"
                target="clearActiveRedemption"
            >
                Ganti Voucher / Kembali
            </x-ui.button>
            <x-ui.button
                variant="primary"
                size="lg"
                wire:click="processActiveRedemption"
                target="processActiveRedemption"
            >
                Proses Penukaran
            </x-ui.button>
        </div>
    </div>
</x-ui.card>

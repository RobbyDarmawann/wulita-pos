<div class="flex flex-col gap-3 md:min-h-0 md:flex-1">
    @if ($activeShift === null)
        <x-ui.page-header
            title="Transaksi"
            description="Transaksi penjualan wajib terikat pada shift kasir yang sedang terbuka."
        />

        <x-ui.empty-state icon="clock">
            Anda belum memiliki shift kerja yang terbuka. Buka shift terlebih dahulu sebelum melayani transaksi.
            <x-slot:action>
                <x-ui.button variant="primary" size="lg" :href="route('kasir.shift')">
                    Buka Shift Sekarang
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <div wire:ignore hidden>
            @vite('resources/js/modules/qr-scanner.js')
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-xl font-semibold text-wulita-dark">Transaksi</h1>
            <p class="text-xs text-wulita-text-secondary">
                Shift aktif sejak {{ $activeShift->opened_at->format('H:i') }} WITA
            </p>
        </div>

        <div class="flex flex-col gap-4 md:min-h-0 md:flex-1 md:flex-row">
            <livewire:cashier.product-grid />

            <aside
                aria-label="Panel keranjang dan pembayaran"
                class="flex flex-col overflow-hidden rounded-xl border border-wulita-border bg-wulita-surface-warm
                    md:h-full md:min-h-0 md:w-80 md:shrink-0 xl:w-96"
            >
                <livewire:cashier.member-picker />
                <livewire:cashier.cart-panel />
                <livewire:cashier.payment-panel />
            </aside>
        </div>

        <livewire:cashier.receipt-modal />
    @endif
</div>

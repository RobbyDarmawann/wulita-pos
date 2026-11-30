<div>
    <x-ui.confirm-modal
        name="struk-transaksi"
        :title="$reprintMode ? 'Cetak Ulang Struk' : 'Transaksi Berhasil Disimpan'"
        confirm-label="Cetak Struk"
        :cancel-label="$reprintMode ? 'Tutup' : 'Transaksi Baru'"
        wire:ignore.self
    >
        @if ($transaction)
            <div data-print-area class="flex flex-col gap-3 text-sm text-wulita-dark">
                <div
                    class="flex flex-col items-center gap-1 border-b border-dashed
                        border-wulita-border-strong pb-3 text-center"
                >
                    <div class="w-24">
                        @include('partials.brand-logo', ['variant' => 'full'])
                    </div>
                    <p class="font-semibold">Wulita Handmade</p>
                    <p class="text-xs text-wulita-text-secondary">Kerajinan Tangan Khas Gorontalo</p>
                </div>

                <dl class="grid grid-cols-2 gap-y-1 text-xs">
                    <dt class="text-wulita-text-secondary">Kode</dt>
                    <dd class="text-right font-medium">{{ $transaction->code }}</dd>
                    <dt class="text-wulita-text-secondary">Waktu</dt>
                    <dd class="text-right">
                        {{ $transaction->created_at->translatedFormat('d F Y') }},
                        {{ $transaction->created_at->format('H:i') }} WITA
                    </dd>
                    <dt class="text-wulita-text-secondary">Kasir</dt>
                    <dd class="truncate text-right">{{ $transaction->cashier->name }}</dd>
                    <dt class="text-wulita-text-secondary">Pelanggan</dt>
                    <dd class="truncate text-right">
                        {{ $transaction->member ? $transaction->member->name : 'Umum' }}
                    </dd>
                </dl>

                <div class="flex flex-col gap-2 border-y border-dashed border-wulita-border-strong py-3">
                    @foreach ($transaction->items as $item)
                        <div class="flex items-start justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <p class="break-words font-medium">{{ $item->displayName() }}</p>
                                <p class="text-wulita-text-secondary">
                                    {{ $item->qty }} x <x-ui.money :amount="$item->price" />
                                </p>
                            </div>
                            <span class="font-medium"><x-ui.money :amount="$item->subtotal" /></span>
                        </div>
                    @endforeach
                </div>

                <dl class="grid grid-cols-2 gap-y-1 text-xs">
                    <dt class="font-semibold">Total</dt>
                    <dd class="text-right text-sm font-semibold">
                        <x-ui.money :amount="$transaction->total" />
                    </dd>
                    <dt class="text-wulita-text-secondary">Metode Bayar</dt>
                    <dd class="text-right font-medium">{{ $transaction->payment_method->label() }}</dd>
                    @if ($transaction->payment_method === \App\Enums\PaymentMethod::Tunai)
                        <dt class="text-wulita-text-secondary">Uang Diterima</dt>
                        <dd class="text-right"><x-ui.money :amount="$transaction->amount_paid" /></dd>
                        <dt class="text-wulita-text-secondary">Kembalian</dt>
                        <dd class="text-right font-medium">
                            <x-ui.money :amount="$transaction->change_amount" />
                        </dd>
                    @endif
                    @if ($transaction->member)
                        <dt class="text-wulita-text-secondary">Poin Didapat</dt>
                        <dd class="text-right font-medium">+{{ $transaction->points_earned }} poin</dd>
                    @endif
                </dl>

                <p class="pt-1 text-center text-xs text-wulita-text-secondary">
                    Terima kasih telah berbelanja di Wulita Handmade.
                </p>
            </div>
        @endif

        <x-slot:confirm>
            <div class="flex flex-col gap-2 md:flex-row">
                @if (! $reprintMode)
                    <x-ui.button variant="secondary" wire:click="startNewSale" target="startNewSale">
                        Transaksi Baru
                    </x-ui.button>
                @endif
                <x-ui.button variant="primary" x-on:click="window.print()">
                    <x-ui.icons.printer class="size-5" />
                    Cetak Struk
                </x-ui.button>
            </div>
        </x-slot:confirm>
    </x-ui.confirm-modal>
</div>

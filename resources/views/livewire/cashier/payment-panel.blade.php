<section
    aria-labelledby="judul-pembayaran"
    class="sticky bottom-0 z-(--wulita-z-sticky) shrink-0 border-t border-wulita-border-strong
        bg-wulita-surface-warm px-2 py-1 md:static md:px-3"
>
    <h2 id="judul-pembayaran" class="sr-only">Ringkasan dan Pembayaran</h2>

    <div class="flex flex-col gap-1">
        @if ($errorMessage)
            <x-ui.alert variant="danger">{{ $errorMessage }}</x-ui.alert>
        @endif

        <div class="flex items-baseline justify-between gap-2">
            <span class="text-xs font-medium text-wulita-dark">Total Bayar</span>
            <span class="whitespace-nowrap text-2xl font-semibold text-wulita-dark">
                <x-ui.money :amount="$total" />
            </span>
        </div>

        <div class="grid grid-cols-2 gap-2" role="group" aria-label="Metode pembayaran">
            <x-ui.button
                :variant="$isCash ? 'secondary' : 'ghost'"
                size="xs"
                wire:click="chooseMethod('tunai')"
                target="chooseMethod"
                :aria-pressed="$isCash ? 'true' : 'false'"
                @class(['border-2 border-wulita-primary bg-wulita-primary-soft font-semibold' => $isCash])
            >
                Tunai
            </x-ui.button>
            <x-ui.button
                :variant="! $isCash ? 'secondary' : 'ghost'"
                size="xs"
                wire:click="chooseMethod('qris')"
                target="chooseMethod"
                :aria-pressed="! $isCash ? 'true' : 'false'"
                @class(['border-2 border-wulita-primary bg-wulita-primary-soft font-semibold' => ! $isCash])
            >
                QRIS
            </x-ui.button>
        </div>

        @if ($isCash)
            <div class="grid grid-cols-2 items-start gap-2">
                <x-ui.input
                    dense
                    label="Uang Diterima (Rp)"
                    name="amountPaidInput"
                    type="number"
                    inputmode="numeric"
                    min="0"
                    step="1"
                    wire:model.live.debounce.150ms="amountPaidInput"
                    placeholder="Contoh: 100000"
                />
                <div class="flex flex-col gap-1">
                    @if ($total > 0 && $shortfall > 0 && $amountPaidInput !== '')
                        <span class="text-xs font-medium leading-4 text-wulita-danger">Kurang</span>
                        <span
                            class="flex h-8 items-center justify-end rounded-lg border border-wulita-danger
                                bg-wulita-danger-soft px-3 text-sm font-semibold text-wulita-danger
                                whitespace-nowrap"
                        >
                            <x-ui.money :amount="$shortfall" />
                        </span>
                    @else
                        <span class="text-xs font-medium leading-4 text-wulita-dark">Kembalian</span>
                        <span
                            class="flex h-8 items-center justify-end rounded-lg border border-wulita-border
                                bg-wulita-surface px-3 text-sm font-semibold text-wulita-dark
                                whitespace-nowrap"
                        >
                            <x-ui.money :amount="$changeAmount" />
                        </span>
                    @endif
                </div>
            </div>
        @else
            <p
                class="rounded-lg border border-wulita-border bg-wulita-surface px-2 py-1
                    text-xs text-wulita-text-secondary"
            >
                Pastikan pembayaran QRIS statis toko sebesar
                <strong class="text-wulita-dark"><x-ui.money :amount="$total" /></strong>
                sudah masuk sebelum konfirmasi.
            </p>
        @endif

        <x-ui.button
            variant="primary"
            size="lg"
            class="w-full"
            wire:click="pay"
            target="pay"
            :disabled="! $canSubmit"
        >
            {{ $isCash ? 'Bayar' : 'Pembayaran QRIS diterima' }}
        </x-ui.button>
    </div>
</section>

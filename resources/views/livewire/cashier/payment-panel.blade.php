<section
    aria-labelledby="judul-pembayaran"
    class="sticky bottom-0 z-(--wulita-z-sticky) shrink-0 border-t border-wulita-border-strong
        bg-wulita-surface-warm px-3 py-2 md:static md:p-3"
>
    <h2 id="judul-pembayaran" class="sr-only">Ringkasan dan Pembayaran</h2>

    <div class="flex flex-col gap-2">
        @if ($errorMessage)
            <x-ui.alert variant="danger">{{ $errorMessage }}</x-ui.alert>
        @endif

        <div class="flex items-baseline justify-between gap-2">
            <span class="text-sm font-medium text-wulita-dark">Total Bayar</span>
            <span class="text-2xl font-semibold text-wulita-dark"><x-ui.money :amount="$total" /></span>
        </div>

        <div class="grid grid-cols-2 gap-2" role="group" aria-label="Metode pembayaran">
            <x-ui.button
                :variant="$isCash ? 'secondary' : 'ghost'"
                wire:click="chooseMethod('tunai')"
                target="chooseMethod"
                :aria-pressed="$isCash ? 'true' : 'false'"
                @class(['border-2 border-wulita-primary bg-wulita-primary-soft font-semibold' => $isCash])
            >
                Tunai
            </x-ui.button>
            <x-ui.button
                :variant="! $isCash ? 'secondary' : 'ghost'"
                wire:click="chooseMethod('qris')"
                target="chooseMethod"
                :aria-pressed="! $isCash ? 'true' : 'false'"
                @class(['border-2 border-wulita-primary bg-wulita-primary-soft font-semibold' => ! $isCash])
            >
                QRIS
            </x-ui.button>
        </div>

        @if ($isCash)
            <x-ui.input
                label="Uang Diterima (Rp)"
                name="amountPaidInput"
                type="number"
                inputmode="numeric"
                min="0"
                step="1"
                wire:model.live.debounce.150ms="amountPaidInput"
                placeholder="Contoh: 100000"
            />
            <div class="flex items-center justify-between text-xs">
                @if ($total > 0 && $shortfall > 0 && $amountPaidInput !== '')
                    <span class="text-wulita-danger">Kurang</span>
                    <span class="font-semibold text-wulita-danger"><x-ui.money :amount="$shortfall" /></span>
                @else
                    <span class="text-wulita-text-secondary">Kembalian</span>
                    <span class="font-semibold text-wulita-dark"><x-ui.money :amount="$changeAmount" /></span>
                @endif
            </div>
        @else
            <p
                class="rounded-lg border border-wulita-border bg-wulita-surface px-3 py-2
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

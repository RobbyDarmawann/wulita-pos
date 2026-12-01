<div class="flex flex-col gap-6">
    <x-ui.page-header
        title="Voucher Saya"
        description="Tunjukkan kode voucher atau QR di bawah kepada kasir saat mengambil produk di toko."
    />

    <div class="lg:max-w-xl">
        @include('partials.member-redemption-tabs', [
            'activeTab' => 'vouchers',
            'waitingCount' => $vouchers->total(),
        ])
    </div>

    @if (session('voucher_created'))
        <x-ui.alert variant="success">
            <span class="break-words">{{ session('voucher_created') }}</span>
        </x-ui.alert>
    @endif

    @if ($successBanner)
        <x-ui.alert variant="success">{{ $successBanner }}</x-ui.alert>
    @endif

    @if ($errorBanner)
        <x-ui.alert variant="danger">{{ $errorBanner }}</x-ui.alert>
    @endif

    <p wire:loading.delay wire:target="previousPage,nextPage" class="text-sm text-wulita-text-secondary">
        Memuat data…
    </p>

    @if ($vouchers->isEmpty())
        <x-ui.empty-state icon="gift">
            Anda belum memiliki voucher penukaran yang menunggu diproses.
            <x-slot:action>
                <x-ui.button variant="primary" :href="route('member.penukaran')">
                    Pilih Produk Penukaran
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 xl:grid-cols-3">
            @foreach ($vouchers as $voucher)
                <x-ui.card class="flex h-full flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-3">
                            @include('partials.image-thumb', [
                                'src' => $voucher->product->thumbnailUrl(),
                                'alt' => $voucher->product->name,
                                'size' => 'sm',
                            ])
                            <div class="min-w-0">
                                <h2 class="break-words text-sm font-semibold text-wulita-dark">
                                    {{ $voucher->product->name }}
                                    @if ($voucher->variant)
                                        — {{ $voucher->variant->name }}
                                    @endif
                                </h2>
                                <p class="text-xs text-wulita-text-secondary">
                                    {{ $voucher->points_spent }} poin · Tanpa batas masa berlaku
                                </p>
                            </div>
                        </div>
                        <x-ui.badge :value="$voucher->status" class="shrink-0" />
                    </div>

                    <div
                        class="flex flex-col items-center gap-3 rounded-lg border border-wulita-border
                            bg-wulita-surface-warm p-4 text-center"
                    >
                        <p class="text-xs font-medium uppercase tracking-wide text-wulita-text-secondary">
                            Kode Voucher
                        </p>
                        <p class="text-2xl font-bold tracking-wider text-wulita-dark">
                            {{ $voucher->code }}
                        </p>
                        <div class="rounded-lg border border-wulita-border bg-wulita-surface p-3">
                            {!! $qrCodes[$voucher->id] !!} {{-- aman: SVG simple-qrcode dari kode server (K6) --}}
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-wulita-border pt-3">
                        <x-ui.button
                            variant="danger"
                            wire:click="promptCancel({{ $voucher->id }})"
                            target="promptCancel({{ $voucher->id }})"
                        >
                            Batalkan
                        </x-ui.button>
                    </div>
                </x-ui.card>
            @endforeach
        </div>

        <x-ui.pagination :paginator="$vouchers" />
    @endif

    <x-ui.confirm-modal
        name="batalkan-voucher"
        title="Batalkan Voucher Penukaran"
        confirm-label="Batalkan Voucher"
        confirm-action="confirmCancel"
        variant="danger"
    >
        Batalkan voucher <strong class="font-semibold">{{ $cancellingLabel }}</strong>?
        Voucher yang dibatalkan tidak dapat dipakai lagi, dan saldo poin Anda tetap utuh.
    </x-ui.confirm-modal>
</div>

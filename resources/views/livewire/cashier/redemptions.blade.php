<div class="flex flex-col gap-6">
    <div wire:ignore hidden>
        @vite('resources/js/modules/qr-scanner.js')
    </div>

    <x-ui.page-header
        title="Penukaran Poin"
        description="Masukkan atau scan QR voucher member, atau inisiasi langsung dari nomor HP member."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('kasir.riwayat-penukaran')">
                Riwayat Penukaran
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($successBanner)
        <x-ui.alert variant="success">{{ $successBanner }}</x-ui.alert>
    @endif

    @if ($errorBanner)
        <x-ui.alert variant="danger">{{ $errorBanner }}</x-ui.alert>
    @endif

    @if ($activeRedemption)
        @include('partials.cashier-redemption-confirm', ['redemption' => $activeRedemption])
    @else
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <x-ui.card class="flex flex-col gap-4">
                <div>
                    <h2 class="text-base font-semibold text-wulita-dark">1. Punya Kode Voucher</h2>
                    <p class="text-sm text-wulita-text-secondary">
                        Masukkan kode voucher atau scan QR voucher berstatus menunggu milik pelanggan.
                    </p>
                </div>
                <form wire:submit="lookupVoucher" class="flex flex-col gap-3">
                    <x-ui.input
                        label="Kode Voucher"
                        name="voucherCodeInput"
                        wire:model="voucherCodeInput"
                        maxlength="20"
                        placeholder="Contoh: WLT-AB12CD"
                    />
                    <x-ui.button type="submit" variant="primary" size="lg" target="lookupVoucher">
                        Cari Voucher
                    </x-ui.button>
                </form>

                @include('partials.qr-scanner-box', [
                    'buttonLabel' => 'Scan QR Voucher',
                    'actionName' => 'scanVoucherQr',
                    'manualInputId' => 'voucherCodeInput',
                    'readerId' => 'qr-reader-voucher',
                ])
            </x-ui.card>

            <x-ui.card class="flex flex-col gap-4">
                <div>
                    <h2 class="text-base font-semibold text-wulita-dark">2. Inisiasi Langsung dari Member</h2>
                    <p class="text-sm text-wulita-text-secondary">
                        Cari nomor HP member untuk melihat produk penukaran yang memenuhi syarat.
                    </p>
                </div>
                <form wire:submit="searchMember" class="flex flex-col gap-3">
                    <x-ui.input
                        label="Nomor HP Member"
                        name="phoneInput"
                        type="tel"
                        inputmode="numeric"
                        wire:model="phoneInput"
                        maxlength="20"
                        placeholder="Contoh: 081234567890"
                    />
                    <x-ui.button type="submit" variant="secondary" size="lg" target="searchMember">
                        Cari Member
                    </x-ui.button>
                </form>
            </x-ui.card>
        </div>

        @if ($selectedMember)
            @include('partials.cashier-redemption-products', [
                'member' => $selectedMember,
                'products' => $eligibleProducts,
            ])
        @endif
    @endif
</div>

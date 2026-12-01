@php
    // Warna kartu level mengikuti persis tabel lencana level SKILL.md 4A tanpa gradasi/kilap.
    $levelVariant = $member->level->badgeVariant();
    $cardThemes = [
        'bronze' => [
            'surface' => 'border-wulita-primary bg-wulita-primary-soft text-wulita-primary',
            'divider' => 'border-wulita-primary',
        ],
        'silver' => [
            'surface' => 'border-wulita-text-secondary bg-wulita-silver-soft text-wulita-text-secondary',
            'divider' => 'border-wulita-text-secondary',
        ],
        'gold' => [
            'surface' => 'border-wulita-warning bg-wulita-primary-soft text-wulita-primary-active',
            'divider' => 'border-wulita-warning',
        ],
    ];
    $theme = $cardThemes[$levelVariant];
@endphp

<div class="flex flex-col gap-6">
    <x-ui.page-header
        title="Beranda Member"
        description="Ringkasan keanggotaan, poin, dan progres level Anda di Wulita Handmade."
    />

    @if (session('member_welcome'))
        <x-ui.alert variant="success">
            <span class="break-words">{{ session('member_welcome') }}</span>
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-stretch">
        <section
            aria-label="Kartu level member"
            @class([
                'flex flex-col justify-between gap-4 rounded-xl border border-l-4 p-4 md:p-6 lg:col-span-7',
                $theme['surface'],
            ])
        >
            <div class="min-w-0">
                <h2 class="break-words text-base font-semibold text-wulita-dark">{{ $member->name }}</h2>
                <p class="text-xs font-medium">
                    {{ $member->phone }} · Kode {{ $member->member_code }}
                </p>
            </div>

            <div @class(['flex flex-col gap-1 border-t pt-4', $theme['divider']])>
                <p class="text-xs font-medium uppercase tracking-wide">Level Saat Ini</p>
                <p class="text-2xl font-semibold">Level {{ $member->level->label() }}</p>
                <p class="text-sm text-wulita-dark">{{ $progressText }}</p>
            </div>

            <div @class(['grid grid-cols-2 gap-4 border-t pt-4', $theme['divider']])>
                <div class="flex flex-col gap-1">
                    <p class="text-xs font-medium uppercase tracking-wide">Saldo Poin</p>
                    <p class="whitespace-nowrap text-2xl font-semibold text-wulita-dark">
                        {{ $member->points_balance }} poin
                    </p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="text-xs font-medium uppercase tracking-wide">Total Transaksi</p>
                    <p class="whitespace-nowrap text-2xl font-semibold text-wulita-dark">
                        {{ $member->total_transactions }}
                    </p>
                </div>
            </div>
        </section>

        <x-ui.card class="flex flex-col justify-center lg:col-span-5">
            @include('partials.member-qr-card', [
                'memberCode' => $member->member_code,
                'qrSvg' => $memberQrSvg,
            ])
        </x-ui.card>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:max-w-lg">
        <x-ui.button variant="secondary" size="lg" :href="route('member.transaksi')" class="w-full">
            Riwayat Transaksi
        </x-ui.button>
        <x-ui.button variant="secondary" size="lg" :href="route('member.poin')" class="w-full">
            Riwayat Poin
        </x-ui.button>
    </div>

    <section aria-label="Voucher menunggu" class="flex flex-col gap-3">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-base font-semibold text-wulita-dark">
                Voucher Menunggu ({{ $waitingCount }})
            </h2>
            @if ($waitingCount > 0)
                <x-ui.button variant="secondary" :href="route('member.voucher')">
                    Lihat QR Voucher
                </x-ui.button>
            @endif
        </div>

        @if ($waitingVouchers->isEmpty())
            <x-ui.empty-state icon="gift">
                Belum ada voucher penukaran yang menunggu diproses di kasir.
                <x-slot:action>
                    <x-ui.button variant="primary" size="lg" :href="route('member.penukaran')">
                        Tukar Poin
                    </x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <x-ui.card class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                @foreach ($waitingVouchers as $voucher)
                    <div
                        @class([
                            'flex items-start justify-between gap-3',
                            'border-t border-wulita-border pt-3 lg:border-t-0 lg:pt-0' => ! $loop->first,
                            'lg:rounded-lg lg:border lg:border-wulita-border lg:p-3',
                        ])
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-wulita-dark">{{ $voucher->code }}</p>
                            <p class="break-words text-sm text-wulita-dark">
                                {{ $voucher->product->name }}
                                @if ($voucher->variant)
                                    — {{ $voucher->variant->name }}
                                @endif
                            </p>
                            <p class="text-xs text-wulita-text-secondary">
                                {{ $voucher->points_spent }} poin · Tunjukkan ke kasir di toko
                            </p>
                        </div>
                        <x-ui.badge :value="$voucher->status" class="shrink-0" />
                    </div>
                @endforeach
            </x-ui.card>

            <x-ui.button variant="primary" size="lg" :href="route('member.penukaran')" class="w-full lg:w-fit">
                Tukar Poin di Katalog Penukaran
            </x-ui.button>
        @endif
    </section>
</div>

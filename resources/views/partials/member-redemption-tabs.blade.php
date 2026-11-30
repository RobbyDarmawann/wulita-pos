@props([
    'activeTab' => 'catalog',
    'waitingCount' => 0,
])

<nav aria-label="Menu penukaran poin" class="grid grid-cols-2 gap-2">
    <a
        href="{{ route('member.penukaran') }}"
        @if ($activeTab === 'catalog') aria-current="page" @endif
        @class([
            'flex min-h-11 items-center justify-center rounded-lg border px-3 text-center text-sm',
            'border-wulita-primary bg-wulita-primary-soft font-semibold text-wulita-primary-active' =>
                $activeTab === 'catalog',
            'border-wulita-border bg-wulita-surface font-medium text-wulita-dark' =>
                $activeTab !== 'catalog',
            'hover:bg-wulita-primary-softer' => $activeTab !== 'catalog',
        ])
    >
        Katalog Penukaran
    </a>
    <a
        href="{{ route('member.voucher') }}"
        @if ($activeTab === 'vouchers') aria-current="page" @endif
        @class([
            'flex min-h-11 items-center justify-center rounded-lg border px-3 text-center text-sm',
            'border-wulita-primary bg-wulita-primary-soft font-semibold text-wulita-primary-active' =>
                $activeTab === 'vouchers',
            'border-wulita-border bg-wulita-surface font-medium text-wulita-dark' =>
                $activeTab !== 'vouchers',
            'hover:bg-wulita-primary-softer' => $activeTab !== 'vouchers',
        ])
    >
        Voucher Saya ({{ $waitingCount }})
    </a>
</nav>

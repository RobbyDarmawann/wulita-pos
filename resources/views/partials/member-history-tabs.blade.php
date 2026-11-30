@props([
    'activeTab' => 'transactions',
])

@php
    $tabs = [
        'transactions' => ['label' => 'Riwayat Transaksi', 'route' => 'member.transaksi'],
        'points' => ['label' => 'Riwayat Poin', 'route' => 'member.poin'],
    ];
@endphp

<nav aria-label="Menu riwayat member" class="grid grid-cols-2 gap-2">
    @foreach ($tabs as $key => $tab)
        @php($isActive = $activeTab === $key)
        <a
            href="{{ route($tab['route']) }}"
            @if ($isActive) aria-current="page" @endif
            @class([
                'flex min-h-11 items-center justify-center rounded-lg border px-3 text-center text-sm',
                'border-wulita-primary bg-wulita-primary-soft font-semibold text-wulita-primary-active' => $isActive,
                'border-wulita-border bg-wulita-surface font-medium text-wulita-dark' => ! $isActive,
                'hover:bg-wulita-primary-softer' => ! $isActive,
            ])
        >
            {{ $tab['label'] }}
        </a>
    @endforeach
</nav>

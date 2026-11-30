<div class="flex flex-col gap-6">
    <x-ui.page-header
        title="Riwayat Penukaran Poin"
        description="Daftar penukaran poin member yang telah Anda proses."
    >
        <x-slot:actions>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="secondary" :href="route('kasir.penukaran')">
                    Layar Penukaran
                </x-ui.button>
                <x-ui.button variant="ghost" :href="route('kasir.riwayat')">
                    Riwayat Penjualan
                </x-ui.button>
            </div>
        </x-slot:actions>
    </x-ui.page-header>

    <p wire:loading.delay wire:target="previousPage,nextPage" class="text-sm text-wulita-text-secondary">
        Memuat data…
    </p>

    @if ($redemptions->isEmpty())
        <x-ui.empty-state icon="gift">
            Belum ada penukaran poin yang Anda proses.
            <x-slot:action>
                <x-ui.button variant="primary" :href="route('kasir.penukaran')">
                    Buka Layar Penukaran
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table :columns="[
            'Kode Voucher',
            'Waktu Proses',
            'Member',
            'Produk',
            ['label' => 'Poin Dipotong', 'align' => 'right'],
            'Status',
        ]">
            @foreach ($redemptions as $redemption)
                <tr class="hover:bg-wulita-primary-softer">
                    <td class="whitespace-nowrap px-4 py-3 font-medium text-wulita-dark">
                        {{ $redemption->code }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-wulita-text-secondary">
                        {{ $redemption->processed_at?->translatedFormat('d F Y') }},
                        {{ $redemption->processed_at?->format('H:i') }} WITA
                    </td>
                    <td class="px-4 py-3 text-wulita-dark">
                        <div class="flex min-w-0 flex-col">
                            <span class="break-words">{{ $redemption->member?->name ?? '—' }}</span>
                            <span class="text-xs text-wulita-text-secondary">
                                {{ $redemption->member?->phone }}
                            </span>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-wulita-dark">
                        <span class="break-words">
                            {{ $redemption->product?->name ?? '—' }}
                            @if ($redemption->variant)
                                — {{ $redemption->variant->name }}
                            @endif
                        </span>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-wulita-danger">
                        -{{ $redemption->points_spent }} poin
                    </td>
                    <td class="px-4 py-3">
                        <x-ui.badge :value="$redemption->status" />
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <x-ui.pagination :paginator="$redemptions" />
    @endif
</div>

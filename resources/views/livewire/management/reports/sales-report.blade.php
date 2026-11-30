<div class="flex flex-col gap-6">
    <x-ui.page-header
        title="Laporan Penjualan"
        :description="'Periode aktif: ' . $periodLabel . ' (WITA).'"
    >
        <x-slot:actions>
            <x-ui.button wire:click="exportExcel" target="exportExcel">
                Ekspor ke Excel
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <form wire:submit="applyFilter" class="flex flex-col gap-3 md:flex-row md:items-end">
        <div class="min-w-0 flex-1">
            <x-ui.input label="Tanggal Mulai" name="startDate" type="date" wire:model="startDate" />
        </div>
        <div class="min-w-0 flex-1">
            <x-ui.input label="Tanggal Akhir" name="endDate" type="date" wire:model="endDate" />
        </div>
        <div class="flex gap-2">
            <x-ui.button type="submit" variant="secondary" target="applyFilter">Terapkan</x-ui.button>
            <x-ui.button variant="ghost" wire:click="resetFilter" target="resetFilter">Bulan Ini</x-ui.button>
        </div>
    </form>

    <section aria-label="Ringkasan penjualan" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        <x-ui.card class="flex flex-col gap-1">
            <p class="text-sm text-wulita-text-secondary">Total Pendapatan</p>
            <p class="whitespace-nowrap text-2xl font-semibold text-wulita-dark">
                <x-ui.money :amount="$summary['totalRevenue']" />
            </p>
            <p class="text-xs text-wulita-text-secondary">{{ $summary['transactionCount'] }} transaksi lunas</p>
        </x-ui.card>

        <x-ui.card class="flex flex-col gap-1">
            <p class="text-sm text-wulita-text-secondary">Total Item Terjual</p>
            <p class="whitespace-nowrap text-2xl font-semibold text-wulita-dark">
                {{ $summary['totalItemsSold'] }}
            </p>
            <p class="text-xs text-wulita-text-secondary">Jumlah unit produk keluar</p>
        </x-ui.card>

        <x-ui.card class="flex flex-col gap-1">
            <p class="text-sm text-wulita-text-secondary">Pembayaran Tunai</p>
            <p class="whitespace-nowrap text-2xl font-semibold text-wulita-dark">
                <x-ui.money :amount="$summary['tunaiRevenue']" />
            </p>
            <p class="text-xs text-wulita-text-secondary">{{ $summary['tunaiCount'] }} transaksi tunai</p>
        </x-ui.card>

        <x-ui.card class="flex flex-col gap-1">
            <p class="text-sm text-wulita-text-secondary">Pembayaran QRIS</p>
            <p class="whitespace-nowrap text-2xl font-semibold text-wulita-dark">
                <x-ui.money :amount="$summary['qrisRevenue']" />
            </p>
            <p class="text-xs text-wulita-text-secondary">{{ $summary['qrisCount'] }} transaksi QRIS</p>
        </x-ui.card>
    </section>

    <p
        wire:loading.delay
        wire:target="applyFilter,resetFilter,previousPage,nextPage"
        class="text-sm text-wulita-text-secondary"
    >Memuat data…</p>

    @if ($transactions->isEmpty())
        <x-ui.empty-state icon="chart-bar">
            Belum ada transaksi penjualan pada rentang tanggal {{ $periodLabel }}.
            <x-slot:action>
                <x-ui.button variant="secondary" wire:click="resetFilter" target="resetFilter">
                    Tampilkan Bulan Ini
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table :columns="[
            'Kode',
            'Waktu',
            'Kasir',
            'Pelanggan',
            'Metode',
            ['label' => 'Total', 'align' => 'right'],
        ]">
            @foreach ($transactions as $tx)
                <tr class="hover:bg-wulita-primary-softer">
                    <td class="px-4 py-3">
                        <div class="flex min-w-0 flex-col">
                            <span class="whitespace-nowrap font-medium text-wulita-dark">{{ $tx->code }}</span>
                            <span class="break-words text-xs text-wulita-text-secondary">
                                {{ $tx->items->map(
                                    fn ($item) => $item->displayName() . ' (x' . $item->qty . ')'
                                )->implode(', ') }}
                            </span>
                        </div>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-wulita-dark">
                        {{ $tx->created_at->timezone('Asia/Makassar')->translatedFormat('d F Y') }},
                        {{ $tx->created_at->timezone('Asia/Makassar')->format('H:i') }} WITA
                    </td>
                    <td class="px-4 py-3">
                        <span class="break-words text-wulita-dark">{{ $tx->cashier->name }}</span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="break-words text-wulita-dark">{{ $tx->member?->name ?? 'Umum' }}</span>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-wulita-dark">
                        {{ $tx->payment_method->label() }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-wulita-dark">
                        <x-ui.money :amount="$tx->total" />
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <x-ui.pagination :paginator="$transactions" />
    @endif
</div>

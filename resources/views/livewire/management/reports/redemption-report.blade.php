<div class="flex flex-col gap-6">
    <x-ui.page-header
        title="Laporan Penukaran"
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

    <section aria-label="Ringkasan penukaran poin" class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <x-ui.card class="flex flex-col gap-1">
            <p class="text-sm text-wulita-text-secondary">Penukaran Terpakai</p>
            <p class="whitespace-nowrap text-2xl font-semibold text-wulita-dark">
                {{ $summary['redemptionCount'] }}
            </p>
            <p class="text-xs text-wulita-text-secondary">Voucher & penukaran langsung diproses kasir</p>
        </x-ui.card>

        <x-ui.card class="flex flex-col gap-1">
            <p class="text-sm text-wulita-text-secondary">Total Poin Terpakai</p>
            <p class="whitespace-nowrap text-2xl font-semibold text-wulita-dark">
                {{ $summary['totalPointsSpent'] }} poin
            </p>
            <p class="text-xs text-wulita-text-secondary">Akumulasi poin member yang ditukarkan</p>
        </x-ui.card>
    </section>

    <p
        wire:loading.delay
        wire:target="applyFilter,resetFilter,previousPage,nextPage"
        class="text-sm text-wulita-text-secondary"
    >Memuat data…</p>

    @if ($redemptions->isEmpty())
        <x-ui.empty-state icon="gift">
            Belum ada penukaran poin terpakai pada rentang tanggal {{ $periodLabel }}.
            <x-slot:action>
                <x-ui.button variant="secondary" wire:click="resetFilter" target="resetFilter">
                    Tampilkan Bulan Ini
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table :columns="[
            'Waktu Proses',
            'Member',
            'Produk',
            ['label' => 'Poin', 'align' => 'right'],
            'Kasir Pemroses',
        ]">
            @foreach ($redemptions as $redemption)
                <tr class="hover:bg-wulita-primary-softer">
                    <td class="whitespace-nowrap px-4 py-3 text-wulita-dark">
                        <div class="flex flex-col">
                            <span>
                                {{ $redemption->processed_at?->timezone('Asia/Makassar')->translatedFormat('d F Y') }},
                                {{ $redemption->processed_at?->timezone('Asia/Makassar')->format('H:i') }} WITA
                            </span>
                            <span class="text-xs text-wulita-text-secondary">{{ $redemption->code }}</span>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex min-w-0 flex-col">
                            <span class="break-words font-medium text-wulita-dark">
                                {{ $redemption->member->name }}
                            </span>
                            <span class="text-xs text-wulita-text-secondary">
                                {{ $redemption->member->member_code }}
                            </span>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex min-w-0 flex-col">
                            <span class="break-words text-wulita-dark">{{ $redemption->product->name }}</span>
                            @if ($redemption->variant)
                                <span class="break-words text-xs text-wulita-text-secondary">
                                    Varian: {{ $redemption->variant->name }}
                                </span>
                            @endif
                        </div>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-wulita-dark">
                        {{ $redemption->points_spent }} poin
                    </td>
                    <td class="px-4 py-3">
                        <span class="break-words text-wulita-dark">{{ $redemption->cashier?->name ?? '-' }}</span>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <x-ui.pagination :paginator="$redemptions" />
    @endif
</div>

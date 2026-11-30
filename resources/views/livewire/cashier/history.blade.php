<div class="flex flex-col gap-6">
    <x-ui.page-header
        title="Riwayat Transaksi"
        description="Daftar penjualan yang Anda proses dari seluruh shift kerja, termasuk cetak ulang struk."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('kasir.riwayat-penukaran')">
                Riwayat Penukaran
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <p wire:loading.delay wire:target="previousPage,nextPage" class="text-sm text-wulita-text-secondary">
        Memuat data…
    </p>

    @if ($transactions->isEmpty())
        <x-ui.empty-state icon="document-text">
            Belum ada transaksi penjualan yang Anda proses.
            <x-slot:action>
                <x-ui.button variant="primary" :href="route('kasir.transaksi')">
                    Buka Layar Transaksi
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table :columns="[
            'Kode',
            'Waktu',
            'Pelanggan',
            'Metode',
            ['label' => 'Item', 'align' => 'right'],
            ['label' => 'Total', 'align' => 'right'],
            'Status',
            'Aksi',
        ]">
            @foreach ($transactions as $transaction)
                <tr class="hover:bg-wulita-primary-softer">
                    <td class="whitespace-nowrap px-4 py-3 font-medium text-wulita-dark">
                        {{ $transaction->code }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-wulita-text-secondary">
                        {{ $transaction->created_at->translatedFormat('d F Y') }},
                        {{ $transaction->created_at->format('H:i') }} WITA
                    </td>
                    <td class="px-4 py-3 text-wulita-dark">
                        @if ($transaction->member)
                            <div class="flex min-w-0 flex-col">
                                <span class="break-words">{{ $transaction->member->name }}</span>
                                <span class="text-xs text-wulita-text-secondary">
                                    +{{ $transaction->points_earned }} poin
                                </span>
                            </div>
                        @else
                            Umum
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-wulita-dark">
                        {{ $transaction->payment_method->label() }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-wulita-text-secondary">
                        {{ $transaction->items_count }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-wulita-dark">
                        <x-ui.money :amount="$transaction->total" />
                    </td>
                    <td class="px-4 py-3">
                        <x-ui.badge :value="$transaction->status" />
                    </td>
                    <td class="px-4 py-3">
                        <x-ui.button
                            variant="secondary"
                            wire:click="showReceipt({{ $transaction->id }})"
                            target="showReceipt"
                        >
                            Lihat Struk
                        </x-ui.button>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <x-ui.pagination :paginator="$transactions" />
    @endif

    <livewire:cashier.receipt-modal :reprint-mode="true" />
</div>

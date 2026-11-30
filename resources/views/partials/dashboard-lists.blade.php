<div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
    <section class="flex flex-col gap-3">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-semibold text-wulita-dark">Stok Menipis</h2>
                <p class="text-xs text-wulita-text-secondary">Produk dan varian dengan sisa stok ≤ 5 unit.</p>
            </div>
            <x-ui.button variant="ghost" :href="route('pemilik.produk')">Kelola Produk</x-ui.button>
        </div>

        @if ($lowStockItems === [])
            <x-ui.empty-state icon="cube">
                Seluruh stok produk dan varian masih aman di atas 5 unit.
                <x-slot:action>
                    <x-ui.button variant="secondary" :href="route('pemilik.produk')">
                        Lihat Semua Produk
                    </x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <x-ui.table :columns="[
                'Produk / Varian',
                'Status',
                ['label' => 'Sisa Stok', 'align' => 'right'],
            ]">
                @foreach ($lowStockItems as $item)
                    <tr class="hover:bg-wulita-primary-softer">
                        <td class="px-4 py-3">
                            <div class="flex min-w-0 flex-col">
                                <a
                                    href="{{ route('pemilik.produk.ubah', $item['product_id']) }}"
                                    class="break-words font-medium text-wulita-primary-hover underline
                                        decoration-wulita-border-strong underline-offset-4
                                        hover:text-wulita-primary-active"
                                >{{ $item['product_name'] }}</a>
                                @if ($item['variant_name'])
                                    <span class="break-words text-xs text-wulita-text-secondary">
                                        Varian: {{ $item['variant_name'] }}
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <x-ui.badge :value="\App\Enums\StockStatus::fromStock($item['stock'])" />
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-wulita-dark">
                            {{ $item['stock'] }}
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </section>

    <section class="flex flex-col gap-3">
        <div>
            <h2 class="text-base font-semibold text-wulita-dark">5 Produk Terlaris Bulan Berjalan</h2>
            <p class="text-xs text-wulita-text-secondary">
                Diurutkan berdasarkan jumlah unit terjual pada {{ $monthLabel }}.
            </p>
        </div>

        @if ($topProducts === [])
            <x-ui.empty-state icon="chart-bar">
                Belum ada penjualan pada bulan {{ $monthLabel }}. Produk terlaris akan tampil setelah transaksi masuk.
                <x-slot:action>
                    <x-ui.button variant="secondary" :href="route('pemilik.laporan')">
                        Buka Laporan Penjualan
                    </x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <x-ui.table :columns="[
                'Produk',
                ['label' => 'Terjual', 'align' => 'right'],
                ['label' => 'Omzet Produk', 'align' => 'right'],
            ]">
                @foreach ($topProducts as $product)
                    <tr class="hover:bg-wulita-primary-softer">
                        <td class="px-4 py-3">
                            <span class="break-words font-medium text-wulita-dark">
                                {{ $product['product_name'] }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right text-wulita-dark">
                            {{ $product['total_qty'] }} unit
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-wulita-dark">
                            <x-ui.money :amount="$product['total_revenue']" />
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </section>
</div>

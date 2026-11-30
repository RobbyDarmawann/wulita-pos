<div class="flex flex-col gap-6">
    <x-ui.page-header
        title="Dashboard"
        :description="'Ringkasan operasional toko per ' . $metrics['todayDateLabel'] . ' (WITA).'"
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('pemilik.laporan')">
                Laporan Penjualan
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <section aria-label="Ringkasan angka utama" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        <x-ui.card class="flex flex-col gap-1">
            <p class="text-sm text-wulita-text-secondary">Omzet Hari Ini</p>
            <p class="whitespace-nowrap text-2xl font-semibold text-wulita-dark">
                <x-ui.money :amount="$metrics['todayRevenue']" />
            </p>
            <p class="text-xs text-wulita-text-secondary">{{ $metrics['todayDateLabel'] }}</p>
        </x-ui.card>

        <x-ui.card class="flex flex-col gap-1">
            <p class="text-sm text-wulita-text-secondary">Omzet Bulan Berjalan</p>
            <p class="whitespace-nowrap text-2xl font-semibold text-wulita-dark">
                <x-ui.money :amount="$metrics['monthRevenue']" />
            </p>
            <p class="text-xs text-wulita-text-secondary">{{ $metrics['monthLabel'] }}</p>
        </x-ui.card>

        <x-ui.card class="flex flex-col gap-1">
            <p class="text-sm text-wulita-text-secondary">Transaksi Hari Ini</p>
            <p class="whitespace-nowrap text-2xl font-semibold text-wulita-dark">
                {{ $metrics['todayTransactions'] }}
            </p>
            <p class="text-xs text-wulita-text-secondary">Penjualan lunas hari ini</p>
        </x-ui.card>

        <x-ui.card class="flex flex-col gap-1">
            <p class="text-sm text-wulita-text-secondary">Penukaran Terpakai</p>
            <p class="whitespace-nowrap text-2xl font-semibold text-wulita-dark">
                {{ $metrics['monthRedemptions'] }}
            </p>
            <p class="text-xs text-wulita-text-secondary">Bulan {{ $metrics['monthLabel'] }}</p>
        </x-ui.card>
    </section>

    <x-ui.card class="flex flex-col gap-4">
        <div class="flex flex-col gap-1">
            <h2 class="text-base font-semibold text-wulita-dark">Omzet 7 Hari Terakhir</h2>
            <p class="text-xs text-wulita-text-secondary">
                Total penjualan harian berdasarkan zona waktu Gorontalo (WITA).
            </p>
        </div>

        <div wire:ignore class="h-64 w-full">
            <canvas
                data-dashboard-revenue-chart
                data-labels='@json($chartLabels)'
                data-full-labels='@json($chartFullLabels)'
                data-values='@json($chartValues)'
                aria-label="Grafik batang omzet 7 hari terakhir"
            ></canvas>
            @vite('resources/js/modules/dashboard-chart.js')
        </div>

        <dl
            aria-label="Ringkasan teks omzet 7 hari terakhir"
            class="grid grid-cols-2 gap-3 border-t border-wulita-border pt-4 md:grid-cols-4 xl:grid-cols-7"
        >
            @foreach ($metrics['dailyRevenue'] as $day)
                <div class="flex min-w-0 flex-col gap-1">
                    <dt class="text-xs text-wulita-text-secondary">{{ $day['fullLabel'] }}</dt>
                    <dd class="whitespace-nowrap text-sm font-medium text-wulita-dark">
                        <x-ui.money :amount="$day['revenue']" />
                    </dd>
                </div>
            @endforeach
        </dl>
    </x-ui.card>

    @include('partials.dashboard-lists', [
        'lowStockItems' => $metrics['lowStockItems'],
        'topProducts' => $metrics['topProducts'],
        'monthLabel' => $metrics['monthLabel'],
    ])
</div>

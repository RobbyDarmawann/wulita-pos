<div class="flex flex-col gap-6">
    <x-ui.page-header
        title="Shift Kasir"
        description="Kelola jam mulai dan selesai tugas kasir serta lihat riwayat shift Anda."
    />

    @if ($successMessage)
        <x-ui.alert variant="success">{{ $successMessage }}</x-ui.alert>
    @endif

    @if ($errorMessage)
        <x-ui.alert variant="danger">{{ $errorMessage }}</x-ui.alert>
    @endif

    @if ($activeShift === null)
        <x-ui.card class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div class="flex min-w-0 flex-col gap-1">
                <h2 class="text-base font-semibold text-wulita-dark">Belum Ada Shift Terbuka</h2>
                <p class="text-sm text-wulita-text-secondary">
                    Buka shift kerja terlebih dahulu sebelum melayani transaksi penjualan di kasir.
                </p>
            </div>
            <div class="shrink-0">
                <x-ui.button
                    variant="primary"
                    size="lg"
                    wire:click="openShift"
                    target="openShift"
                    class="w-full md:w-auto"
                >
                    Buka Shift
                </x-ui.button>
            </div>
        </x-ui.card>
    @else
        <x-ui.card class="flex flex-col gap-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex min-w-0 flex-col gap-1">
                    <p class="text-xs font-medium uppercase tracking-wide text-wulita-text-secondary">
                        Waktu Mulai Shift
                    </p>
                    <p class="text-xl font-semibold text-wulita-dark">
                        {{ $activeShift->opened_at->translatedFormat('d F Y') }},
                        pukul {{ $activeShift->opened_at->format('H:i') }} WITA
                    </p>
                </div>
                <x-ui.badge :value="$activeShift->status()" />
            </div>

            <div
                class="flex flex-col gap-3 border-t border-wulita-border pt-4
                    md:flex-row md:items-center md:justify-between"
            >
                <x-ui.button
                    variant="primary"
                    size="lg"
                    :href="route('kasir.transaksi')"
                    class="w-full md:w-auto"
                >
                    Ke Layar Transaksi
                </x-ui.button>

                <x-ui.button
                    variant="danger"
                    size="lg"
                    wire:click="confirmCloseShift"
                    target="confirmCloseShift"
                    class="w-full md:w-auto"
                >
                    Tutup Shift
                </x-ui.button>
            </div>
        </x-ui.card>

        <x-ui.confirm-modal
            name="close-shift"
            title="Tutup Shift Kerja"
            confirm-label="Tutup Shift"
            confirm-action="closeShift"
            variant="danger"
            wire:ignore.self
        >
            Tutup shift kerja yang dimulai pada
            {{ $activeShift->opened_at->translatedFormat('d F Y') }}
            pukul {{ $activeShift->opened_at->format('H:i') }} WITA?
            Sesudah ditutup, Anda perlu membuka shift baru untuk mencatat transaksi berikutnya.
        </x-ui.confirm-modal>
    @endif

    <section class="flex flex-col gap-3">
        <h2 class="text-base font-semibold text-wulita-dark">Riwayat Shift Saya</h2>

        <p
            wire:loading.delay
            wire:target="openShift,closeShift,previousPage,nextPage"
            class="text-sm text-wulita-text-secondary"
        >Memuat data…</p>

        @if ($shifts->isEmpty())
            <x-ui.empty-state>
                Belum ada riwayat shift untuk akun Anda. Tekan tombol "Buka Shift" saat mulai bertugas.
                <x-slot:action>
                    @if ($activeShift === null)
                        <x-ui.button variant="secondary" wire:click="openShift" target="openShift">
                            Buka Shift Pertama
                        </x-ui.button>
                    @else
                        <x-ui.button variant="secondary" :href="route('kasir.transaksi')">
                            Ke Layar Transaksi
                        </x-ui.button>
                    @endif
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <x-ui.table :columns="['Tanggal', 'Jam Buka', 'Jam Tutup', 'Status']">
                @foreach ($shifts as $shift)
                    <tr class="hover:bg-wulita-primary-softer">
                        <td class="whitespace-nowrap px-4 py-3 font-medium text-wulita-dark">
                            {{ $shift->opened_at->translatedFormat('d F Y') }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-wulita-dark">
                            {{ $shift->opened_at->format('H:i') }} WITA
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-wulita-text-secondary">
                            {{ $shift->closed_at ? $shift->closed_at->format('H:i') . ' WITA' : '—' }}
                        </td>
                        <td class="px-4 py-3">
                            <x-ui.badge :value="$shift->status()" />
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <x-ui.pagination :paginator="$shifts" />
        @endif
    </section>
</div>

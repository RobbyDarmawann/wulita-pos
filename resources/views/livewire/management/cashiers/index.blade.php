<div class="flex flex-col gap-6">
    <x-ui.page-header
        title="Akun Kasir"
        description="Kelola akun petugas kasir untuk masuk dan melayani transaksi di toko."
    >
        <x-slot:actions>
            @if (! $showCreateForm)
                <x-ui.button wire:click="openCreateForm" target="openCreateForm">
                    Tambah Kasir
                </x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($successMessage)
        <x-ui.alert variant="success">{{ $successMessage }}</x-ui.alert>
    @endif

    @if ($errorMessage)
        <x-ui.alert variant="danger">{{ $errorMessage }}</x-ui.alert>
    @endif

    @if ($errors->has('targetId'))
        <x-ui.alert variant="danger">{{ $errors->first('targetId') }}</x-ui.alert>
    @endif

    @if ($showCreateForm)
        @include('partials.create-cashier-form')
    @endif

    <p
        wire:loading.delay
        wire:target="previousPage,nextPage,confirmDeactivate,deactivateCashier,activateCashier"
        class="text-sm text-wulita-text-secondary"
    >Memuat data…</p>

    @if ($cashiers->isEmpty() && ! $showCreateForm)
        <x-ui.empty-state>
            Belum ada akun kasir terdaftar. Tambahkan akun kasir pertama agar petugas toko dapat mulai melayani
            transaksi.
            <x-slot:action>
                <x-ui.button variant="secondary" wire:click="openCreateForm" target="openCreateForm">
                    Tambah Kasir Pertama
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @elseif ($cashiers->isNotEmpty())
        <x-ui.table :columns="['Nama Kasir', 'Username', 'Status', 'Waktu Dibuat', 'Aksi']">
            @foreach ($cashiers as $cashier)
                <tr class="hover:bg-wulita-primary-softer">
                    <td class="px-4 py-3">
                        <div class="flex min-w-0 flex-col">
                            <span class="break-words font-medium text-wulita-dark">{{ $cashier->name }}</span>
                            @if ($cashier->has_open_shift)
                                <span class="text-xs font-medium text-wulita-primary-hover">
                                    Sedang membuka shift
                                </span>
                            @endif
                        </div>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-wulita-dark">{{ $cashier->username }}</td>
                    <td class="px-4 py-3">
                        <x-ui.badge :value="$cashier->accountStatus()" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3">
                        <div class="flex flex-col">
                            <span class="text-wulita-dark">
                                {{ $cashier->created_at?->translatedFormat('d F Y') ?? '-' }}
                            </span>
                            @if ($cashier->created_at)
                                <span class="text-xs text-wulita-text-secondary">
                                    {{ $cashier->created_at->format('H:i') }} WITA
                                </span>
                            @endif
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        @if ($cashier->is_active)
                            <x-ui.button
                                variant="ghost"
                                wire:click="confirmDeactivate({{ $cashier->id }})"
                                target="confirmDeactivate({{ $cashier->id }})"
                            >
                                Nonaktifkan
                            </x-ui.button>
                        @else
                            <x-ui.button
                                variant="secondary"
                                wire:click="activateCashier({{ $cashier->id }})"
                                target="activateCashier({{ $cashier->id }})"
                            >
                                Aktifkan Kembali
                            </x-ui.button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <x-ui.pagination :paginator="$cashiers" />
    @endif

    <x-ui.confirm-modal
        name="deactivate-cashier"
        title="Nonaktifkan Akun Kasir"
        confirm-label="Nonaktifkan Akun"
        confirm-action="deactivateCashier"
        variant="danger"
    >
        Nonaktifkan akun kasir {{ $deactivatingLabel ?? 'ini' }}? Petugas tidak dapat masuk atau membuka halaman
        kasir selama akun dinonaktifkan, tetapi seluruh riwayat shift dan transaksinya tetap tersimpan.
    </x-ui.confirm-modal>
</div>

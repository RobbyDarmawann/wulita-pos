<div class="flex flex-col gap-6">
    <x-ui.page-header
        title="Transaksi"
        description="Daftarkan member baru langsung dari area kasir."
    >
        <x-slot:actions>
            @if (! $showRegisterForm)
                <x-ui.button wire:click="openRegisterForm" target="openRegisterForm">
                    Daftarkan Member
                </x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($successMessage)
        <x-ui.alert variant="success">{{ $successMessage }}</x-ui.alert>
    @endif

    @if ($showRegisterForm)
        <livewire:staff.register-member />
    @endif

    <x-ui.empty-state>
        Keranjang transaksi penjualan akan diaktifkan sesudah pembukaan shift tersedia pada tahap berikutnya.
    </x-ui.empty-state>
</div>

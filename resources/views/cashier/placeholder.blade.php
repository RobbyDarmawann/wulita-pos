<x-layouts::cashier :title="$title">
    <x-ui.page-header :title="$title" />
    <x-ui.empty-state>
        Halaman {{ $title }} sedang dalam pengembangan dan akan diisi pada tahap berikutnya.
        <x-slot:action>
            <x-ui.button variant="secondary" :href="route('kasir.transaksi')">
                Buka Halaman Transaksi & Pendaftaran Member
            </x-ui.button>
        </x-slot:action>
    </x-ui.empty-state>
</x-layouts::cashier>

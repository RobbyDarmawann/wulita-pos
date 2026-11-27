{{-- Halaman error bersama: tanpa stack trace, query, atau path server (K14). --}}
<x-layouts::guest :title="$title">
    <x-ui.card class="flex flex-col gap-4">
        <x-ui.page-header :title="$title" :description="'Kode ' . $code" />
        <p class="text-sm text-wulita-dark">{{ $message }}</p>
        <div>
            <x-ui.button variant="secondary" :href="url('/')">Kembali ke beranda</x-ui.button>
        </div>
    </x-ui.card>
</x-layouts::guest>

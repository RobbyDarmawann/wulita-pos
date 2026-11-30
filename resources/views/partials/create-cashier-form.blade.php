<x-ui.card>
    <form wire:submit="createCashier" class="flex flex-col gap-4">
        <div class="flex flex-col gap-1">
            <h2 class="text-base font-semibold text-wulita-dark">Tambah Akun Kasir</h2>
            <p class="text-xs text-wulita-text-secondary">
                Akun baru otomatis berperan kasir dan dapat langsung masuk melalui halaman masuk terpadu.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <x-ui.input
                label="Nama Kasir"
                name="form.name"
                id="cashier-name"
                wire:model="form.name"
                maxlength="100"
                autocomplete="name"
                placeholder="Mis. Siti Aminah"
            />

            <x-ui.input
                label="Username"
                name="form.username"
                id="cashier-username"
                wire:model="form.username"
                maxlength="50"
                autocomplete="off"
                placeholder="Mis. kasir2"
                help="Diawali huruf, 3–50 karakter (huruf kecil, angka, titik, garis bawah, atau tanda hubung)."
            />

            <x-ui.input
                label="Kata Sandi"
                name="form.password"
                id="cashier-password"
                type="password"
                wire:model="form.password"
                maxlength="255"
                autocomplete="new-password"
                help="Minimal 8 karakter."
            />

            <x-ui.input
                label="Konfirmasi Kata Sandi"
                name="form.password_confirmation"
                id="cashier-password-confirmation"
                type="password"
                wire:model="form.password_confirmation"
                maxlength="255"
                autocomplete="new-password"
            />
        </div>

        <div class="flex flex-col gap-3 md:flex-row md:items-center">
            <x-ui.button type="submit" target="createCashier" class="w-full md:w-auto">
                Simpan Kasir
            </x-ui.button>
            <x-ui.button variant="ghost" wire:click="cancelCreate" target="cancelCreate" class="w-full md:w-auto">
                Batal
            </x-ui.button>
        </div>
    </form>
</x-ui.card>

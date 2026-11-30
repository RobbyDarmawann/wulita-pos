<div>
@if ($compact)
    <form wire:submit="save" class="flex flex-col gap-3">
        <x-ui.input
            label="Nama Lengkap"
            name="form.name"
            wire:model="form.name"
            maxlength="100"
            placeholder="Contoh: Siti Aminah"
            required
        />
        <x-ui.input
            label="Nomor HP"
            name="form.phone"
            type="tel"
            inputmode="numeric"
            wire:model="form.phone"
            maxlength="20"
            placeholder="Contoh: 081234567890"
            required
        />
        <x-ui.input
            label="Kata Sandi Awal"
            name="form.password"
            type="password"
            wire:model="form.password"
            autocomplete="new-password"
            help="Minimal 6 karakter, diberikan kepada member saat pendaftaran."
            required
        />
        <x-ui.button type="submit" variant="primary" target="save" class="w-full">
            Simpan & Kaitkan Member
        </x-ui.button>
    </form>
@else
    <x-ui.card>
        <form wire:submit="save" class="flex flex-col gap-4">
            <div>
                <h2 class="text-base font-semibold text-wulita-dark">Pendaftaran Member Baru</h2>
                <p class="text-sm text-wulita-text-secondary">
                    Isi nama, nomor HP unik, dan kata sandi awal untuk pelanggan.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <x-ui.input
                    label="Nama Lengkap"
                    name="form.name"
                    wire:model="form.name"
                    maxlength="100"
                    placeholder="Contoh: Siti Aminah"
                    required
                />
                <x-ui.input
                    label="Nomor HP"
                    name="form.phone"
                    type="tel"
                    inputmode="numeric"
                    wire:model="form.phone"
                    maxlength="20"
                    placeholder="Contoh: 081234567890"
                    required
                />
                <x-ui.input
                    label="Kata Sandi Awal"
                    name="form.password"
                    type="password"
                    wire:model="form.password"
                    autocomplete="new-password"
                    help="Minimal 6 karakter, diberikan kepada member saat pendaftaran."
                    required
                />
            </div>

            <div class="flex flex-col gap-3 md:flex-row">
                <x-ui.button type="submit" variant="primary" target="save" class="w-full md:w-auto">
                    Simpan Member
                </x-ui.button>
                <x-ui.button variant="ghost" wire:click="cancel" target="cancel" class="w-full md:w-auto">
                    Batal
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endif
</div>

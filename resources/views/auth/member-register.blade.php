<x-layouts::guest title="Daftar Member">
    <x-ui.card class="relative overflow-hidden">
        {{-- Latar samar motif manik (aset merek); dekoratif, opacity 0.10 dalam rentang 0.07–0.12. --}}
        <div aria-hidden="true" class="pointer-events-none pola-manik absolute inset-0 opacity-10"></div>
        <form
            method="POST"
            action="{{ route('member.register.store') }}"
            class="relative flex flex-col gap-4"
            x-data="{ sending: false }"
            x-on:submit="sending = true"
        >
            @csrf
            <x-ui.page-header
                title="Daftar Member"
                description="Daftarkan nomor HP Anda untuk mengumpulkan poin dan memantau level member."
            />
            <img
                src="{{ asset('images/elemen/pemisah-manik.svg') }}"
                width="640"
                height="56"
                alt=""
                decoding="async"
                class="mx-auto w-full max-w-xs"
            >
            <x-ui.input
                label="Nama lengkap"
                name="name"
                :value="old('name')"
                autocomplete="name"
                maxlength="100"
                required
                autofocus
            />
            <x-ui.input
                label="Nomor HP"
                name="phone"
                type="tel"
                inputmode="numeric"
                :value="old('phone')"
                autocomplete="tel"
                maxlength="20"
                help="Gunakan angka saja, misalnya 081234567890."
                required
            />
            <x-ui.input
                label="Kata sandi"
                name="password"
                type="password"
                autocomplete="new-password"
                help="Minimal 6 karakter."
                required
            />
            <x-ui.input
                label="Konfirmasi kata sandi"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                required
            />
            <x-ui.button type="submit" variant="primary" size="lg" class="w-full" busy="sending">
                Daftar Member
            </x-ui.button>
            <div class="flex flex-col gap-2 border-t border-wulita-border pt-4">
                <x-ui.button
                    variant="secondary"
                    size="lg"
                    :href="route('home')"
                    class="w-full"
                >
                    Lihat Katalog
                </x-ui.button>
                <x-ui.button
                    variant="ghost"
                    size="lg"
                    :href="route('login')"
                    class="w-full underline underline-offset-4"
                >
                    Sudah punya akun? Masuk
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts::guest>

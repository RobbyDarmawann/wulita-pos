<x-layouts::guest title="Masuk">
    <x-ui.card class="relative overflow-hidden">
        {{-- Latar samar motif manik (aset merek); dekoratif, opacity 0.10 dalam rentang 0.07–0.12. --}}
        <div aria-hidden="true" class="pointer-events-none pola-manik absolute inset-0 opacity-10"></div>
        <form
            method="POST"
            action="{{ route('login.store') }}"
            class="relative flex flex-col gap-4"
            x-data="{ sending: false }"
            x-on:submit="sending = true"
        >
            @csrf
            <x-ui.page-header
                title="Masuk"
                description="Masuk untuk mengelola toko atau memantau keanggotaan Wulita Handmade."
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
                label="Username atau Nomor HP"
                name="identifier"
                :value="old('identifier')"
                autocomplete="username"
                maxlength="50"
                help="Pemilik & kasir masuk dengan username; pelanggan masuk dengan nomor HP."
                required
                autofocus
            />
            <x-ui.input
                label="Kata Sandi"
                name="password"
                type="password"
                autocomplete="current-password"
                required
            />
            <x-ui.button type="submit" variant="primary" size="lg" class="w-full" busy="sending">
                Masuk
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
                    :href="route('member.register')"
                    class="w-full underline underline-offset-4"
                >
                    Belum punya akun? Daftar sebagai pelanggan
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts::guest>

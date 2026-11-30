<x-layouts::guest title="Masuk Member">
    <x-ui.card class="relative overflow-hidden">
        {{-- Latar samar motif manik (aset merek); dekoratif, opacity 0.10 dalam rentang 0.07–0.12. --}}
        <div aria-hidden="true" class="pola-manik absolute inset-0 opacity-10"></div>
        <form
            method="POST"
            action="{{ route('member.login.store') }}"
            class="relative flex flex-col gap-4"
            x-data="{ sending: false }"
            x-on:submit="sending = true"
        >
            @csrf
            <x-ui.page-header
                title="Masuk Member"
                description="Masuk dengan nomor HP untuk melihat poin, level, dan katalog produk."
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
                label="Nomor HP"
                name="phone"
                type="tel"
                inputmode="numeric"
                :value="old('phone')"
                autocomplete="tel"
                maxlength="20"
                required
                autofocus
            />
            <x-ui.input
                label="Kata sandi"
                name="password"
                type="password"
                autocomplete="current-password"
                required
            />
            <x-ui.button type="submit" variant="primary" size="lg" class="w-full" busy="sending">
                Masuk
            </x-ui.button>
            <div class="border-t border-wulita-border pt-3">
                <x-ui.button
                    variant="ghost"
                    size="lg"
                    :href="route('member.register')"
                    class="w-full underline underline-offset-4"
                >
                    Belum punya akun? Daftar
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts::guest>

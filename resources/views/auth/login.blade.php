<x-layouts::guest title="Masuk">
    <x-ui.card class="relative overflow-hidden">
        {{-- Latar samar motif manik (aset merek); dekoratif, opacity 0.10 dalam rentang 0.07–0.12. --}}
        <div aria-hidden="true" class="pola-manik absolute inset-0 opacity-10"></div>
        <form
            method="POST"
            action="{{ route('login.store') }}"
            class="relative flex flex-col gap-4"
            x-data="{ sending: false }"
            x-on:submit="sending = true"
        >
            @csrf
            <x-ui.page-header title="Masuk Staf" description="Masuk sebagai pemilik atau kasir toko." />
            <img
                src="{{ asset('images/elemen/pemisah-manik.svg') }}"
                width="640"
                height="56"
                alt=""
                decoding="async"
                class="mx-auto w-full max-w-xs"
            >
            <x-ui.input
                label="Username"
                name="username"
                :value="old('username')"
                autocomplete="username"
                maxlength="50"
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
            <x-ui.button type="submit" variant="primary" size="lg" class="w-full" busy="sending">Masuk</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts::guest>

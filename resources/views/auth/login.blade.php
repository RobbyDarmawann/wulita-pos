<x-layouts::guest title="Masuk">
    <x-ui.card>
        <form
            method="POST"
            action="{{ route('login.store') }}"
            class="flex flex-col gap-4"
            x-data="{ sending: false }"
            x-on:submit="sending = true"
        >
            @csrf
            <x-ui.page-header title="Masuk Staf" description="Masuk sebagai pemilik atau kasir toko." />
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

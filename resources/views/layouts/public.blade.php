@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.app-head', ['title' => $title])
</head>
<body class="flex min-h-dvh flex-col font-sans antialiased">
    <header class="border-b border-wulita-border bg-wulita-surface-warm">
        <div
            class="mx-auto flex min-h-(--wulita-header-height) w-full max-w-7xl items-center
                justify-between gap-3 px-4 py-2 md:px-6"
        >
            <a href="{{ route('home') }}" class="block w-28 shrink-0" aria-label="Beranda Wulita Handmade">
                @include('partials.brand-logo', ['variant' => 'full'])
            </a>
            <nav aria-label="Akses akun" class="flex items-center gap-2">
                <x-ui.button variant="ghost" :href="route('login')">
                    Masuk
                </x-ui.button>
                <x-ui.button variant="primary" :href="route('member.register')">
                    Daftar
                </x-ui.button>
            </nav>
        </div>
    </header>
    {{-- Lapisan latar POS hanya di area konten agar konsisten dengan layout area lain. --}}
    <div class="relative flex-1">
        <div aria-hidden="true" class="pola-pos pointer-events-none absolute inset-0 opacity-5"></div>
        <main class="relative mx-auto flex w-full max-w-7xl flex-col gap-6 px-4 py-6 md:px-6">
            {{ $slot }}
        </main>
    </div>
    @livewireScripts
</body>
</html>

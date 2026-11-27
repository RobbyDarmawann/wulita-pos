@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.app-head', ['title' => $title])
</head>
<body class="min-h-dvh font-sans antialiased">
    {{-- Kerangka area member (mobile-first, satu kolom); menu bawah ditambahkan saat halamannya dibangun. --}}
    <header class="border-b border-wulita-border bg-wulita-surface-warm">
        <div class="mx-auto flex min-h-(--wulita-header-height) w-full max-w-md items-center px-4 py-2">
            <div class="w-24">
                @include('partials.brand-logo', ['variant' => 'full'])
            </div>
        </div>
    </header>
    <main class="mx-auto flex w-full max-w-md flex-col gap-6 px-4 py-6">
        {{ $slot }}
    </main>
    @livewireScripts
</body>
</html>

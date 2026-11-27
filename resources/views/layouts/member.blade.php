@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title . ' — ' : '' }}Wulita Handmade</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh font-sans antialiased">
    {{-- Kerangka area member (mobile-first, satu kolom); menu bawah ditambahkan saat halamannya dibangun. --}}
    <header class="border-b border-wulita-border bg-wulita-surface-warm">
        <div class="mx-auto flex h-(--wulita-header-height) w-full max-w-md items-center px-4">
            <span class="text-base font-semibold text-wulita-dark">Wulita Handmade</span>
        </div>
    </header>
    <main class="mx-auto flex w-full max-w-md flex-col gap-6 px-4 py-6">
        {{ $slot }}
    </main>
    @livewireScripts
</body>
</html>

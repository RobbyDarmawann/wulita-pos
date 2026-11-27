@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.app-head', ['title' => $title])
</head>
<body class="flex min-h-dvh flex-col font-sans antialiased">
    {{-- Kerangka area member (mobile-first, satu kolom); menu bawah ditambahkan saat halamannya dibangun. --}}
    <header class="border-b border-wulita-border bg-wulita-surface-warm">
        <div class="mx-auto flex min-h-(--wulita-header-height) w-full max-w-md items-center px-4 py-2">
            <div class="w-24">
                @include('partials.brand-logo', ['variant' => 'full'])
            </div>
        </div>
    </header>
    {{-- Lapisan latar POS hanya di area konten (di bawah header); tidak menggeser tata letak. --}}
    <div class="relative flex-1">
        <div aria-hidden="true" class="pola-pos pointer-events-none absolute inset-0 opacity-5"></div>
        <main class="relative mx-auto flex w-full max-w-md flex-col gap-6 px-4 py-6">
            {{ $slot }}
        </main>
    </div>
    @livewireScripts
</body>
</html>

@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.app-head', ['title' => $title])
</head>
<body class="relative min-h-dvh font-sans antialiased">
    {{-- Lapisan latar POS menutupi layar; fixed + pointer-events-none agar tidak menghalangi klik. --}}
    <div aria-hidden="true" class="pola-pos pointer-events-none fixed inset-0 opacity-7"></div>
    <main class="relative flex min-h-dvh items-center justify-center px-4 py-4 md:py-6">
        <div class="flex w-full max-w-md flex-col gap-3">
            <a href="{{ route('home') }}" class="mx-auto block w-28" aria-label="Beranda Katalog Wulita Handmade">
                @include('partials.brand-logo', ['variant' => 'full'])
            </a>
            {{ $slot }}
        </div>
    </main>
    @livewireScripts
</body>
</html>

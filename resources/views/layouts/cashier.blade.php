@props(['title' => null, 'lockViewport' => false])

<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.app-head', ['title' => $title])
</head>
<body class="font-sans antialiased">
    <div x-data="{ menuOpen: false }" class="flex h-dvh flex-col md:flex-row">
        @include('partials.app-sidebar', ['items' => config('navigation.cashier')])
        @include('partials.app-mobile-nav', ['items' => config('navigation.cashier')])
        {{-- Layar kasir memakai lebar penuh; tinggi tetap h-dvh agar panel total selalu terlihat (4D). --}}
        <div class="relative min-h-0 min-w-0 flex-1">
            <div aria-hidden="true" class="pola-pos pointer-events-none absolute inset-0 opacity-5"></div>
            <main @class([
                'relative flex h-full min-h-0 flex-col overflow-y-auto',
                'md:overflow-hidden' => $lockViewport,
            ])>
                <div class="flex min-h-0 w-full flex-1 flex-col gap-2 px-3 py-2 md:px-4">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
    @livewireScripts
</body>
</html>

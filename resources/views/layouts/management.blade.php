@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.app-head', ['title' => $title])
</head>
<body class="font-sans antialiased">
    <div x-data="{ menuOpen: false }" class="flex h-dvh flex-col md:flex-row">
        @include('partials.app-sidebar', ['items' => config('navigation.management')])
        @include('partials.app-mobile-nav', ['items' => config('navigation.management')])
        {{-- Lapisan latar POS di luar wadah scroll agar tetap menutupi area konten saat digulir. --}}
        <div class="relative min-h-0 min-w-0 flex-1">
            <div aria-hidden="true" class="pola-pos pointer-events-none absolute inset-0 opacity-5"></div>
            <main class="relative h-full overflow-y-auto">
                <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 px-4 py-6 md:px-6 xl:px-8">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
    @livewireScripts
</body>
</html>

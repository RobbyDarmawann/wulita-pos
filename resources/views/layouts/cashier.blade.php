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
<body class="font-sans antialiased">
    <div x-data="{ menuOpen: false }" class="flex h-dvh flex-col md:flex-row">
        @include('partials.app-sidebar', ['items' => config('navigation.cashier')])
        @include('partials.app-mobile-nav', ['items' => config('navigation.cashier')])
        {{-- Layar kasir memakai lebar penuh; tinggi tetap h-dvh agar panel total selalu terlihat (4D). --}}
        <main class="flex min-h-0 flex-1 flex-col overflow-y-auto">
            <div class="flex min-h-0 w-full flex-1 flex-col gap-6 px-4 py-6 md:px-6">
                {{ $slot }}
            </div>
        </main>
    </div>
    @livewireScripts
</body>
</html>

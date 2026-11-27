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
        <main class="min-h-0 flex-1 overflow-y-auto">
            <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 px-4 py-6 md:px-6 xl:px-8">
                {{ $slot }}
            </div>
        </main>
    </div>
    @livewireScripts
</body>
</html>

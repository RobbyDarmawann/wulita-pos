@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.app-head', ['title' => $title])
</head>
<body class="font-sans antialiased">
    <main class="flex min-h-dvh items-center justify-center px-4 py-10">
        <div class="flex w-full max-w-md flex-col gap-6">
            <div class="mx-auto w-40">
                @include('partials.brand-logo', ['variant' => 'full'])
            </div>
            {{ $slot }}
        </div>
    </main>
    @livewireScripts
</body>
</html>

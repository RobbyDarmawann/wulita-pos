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
    <main class="flex min-h-dvh items-center justify-center px-4 py-10">
        <div class="flex w-full max-w-md flex-col gap-6">
            <p class="text-center text-base font-semibold text-wulita-dark">Wulita Handmade</p>
            {{ $slot }}
        </div>
    </main>
    @livewireScripts
</body>
</html>

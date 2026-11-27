@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.app-head', ['title' => $title])
</head>
<body class="font-sans antialiased">
    {{-- Lapisan latar POS menutupi seluruh layar; fixed + pointer-events-none agar tidak menggeser/menghalangi klik. --}}
    <div aria-hidden="true" class="pola-pos pointer-events-none fixed inset-0 opacity-7"></div>
    <main class="relative flex min-h-dvh items-center justify-center px-4 py-10">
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

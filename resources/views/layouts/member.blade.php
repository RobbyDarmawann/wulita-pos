@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.app-head', ['title' => $title])
</head>
<body class="flex min-h-dvh flex-col font-sans antialiased">
    {{-- Area member mobile-first satu kolom max-w-md (SKILL.md 4D, 5A-4). --}}
    <header class="border-b border-wulita-border bg-wulita-surface-warm">
        <div
            class="mx-auto flex min-h-(--wulita-header-height) w-full max-w-md items-center
                justify-between gap-3 px-4 py-2"
        >
            <div class="w-24">
                @include('partials.brand-logo', ['variant' => 'full'])
            </div>
            <form method="POST" action="{{ route('member.logout') }}">
                @csrf
                <x-ui.button type="submit" variant="ghost" aria-label="Keluar">
                    <x-ui.icons.arrow-right-start-on-rectangle class="size-5 shrink-0" />
                    <span>Keluar</span>
                </x-ui.button>
            </form>
        </div>
    </header>
    {{-- Lapisan latar POS hanya di area konten (di bawah header); tidak menggeser tata letak. --}}
    <div class="relative flex-1">
        <div aria-hidden="true" class="pola-pos pointer-events-none absolute inset-0 opacity-5"></div>
        <main class="relative mx-auto flex w-full max-w-md flex-col gap-6 px-4 py-6">
            {{ $slot }}
        </main>
    </div>
    <nav
        aria-label="Menu member"
        class="sticky bottom-0 z-(--wulita-z-sticky) border-t border-wulita-border bg-wulita-surface-warm"
    >
        <div
            class="mx-auto grid min-h-(--wulita-bottom-nav-height) w-full max-w-md grid-cols-4 gap-1 px-2 py-2"
        >
            @foreach (config('navigation.member') as $item)
                @php($active = request()->routeIs($item['active'] ?? $item['route']))
                <a
                    href="{{ route($item['route']) }}"
                    aria-label="{{ $item['label'] }}"
                    @if ($active) aria-current="page" @endif
                    @class([
                        'flex min-h-11 min-w-11 flex-col items-center justify-center gap-1 rounded-lg',
                        'border-b-2 px-2 py-1 text-sm',
                        'border-wulita-primary bg-wulita-primary-soft font-semibold' => $active,
                        'text-wulita-primary-active' => $active,
                        'border-transparent text-wulita-text-secondary' => ! $active,
                        'hover:bg-wulita-primary-soft hover:text-wulita-dark' => ! $active,
                    ])
                >
                    <x-dynamic-component :component="'ui.icons.' . $item['icon']" class="size-5 shrink-0" />
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>
    @livewireScripts
</body>
</html>

@props(['title' => null])
@php($navItems = config('navigation.member'))

<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.app-head', ['title' => $title])
</head>
<body class="flex min-h-dvh flex-col font-sans antialiased">
    {{-- Mobile-first satu kolom max-w-md; melebar ke max-w-7xl dengan navigasi atas mulai lg. --}}
    <header class="border-b border-wulita-border bg-wulita-surface-warm">
        <div
            class="mx-auto flex min-h-(--wulita-header-height) w-full max-w-md items-center
                justify-between gap-4 px-4 py-2 lg:max-w-7xl lg:px-6"
        >
            <a href="{{ route('member.beranda') }}" class="block w-24 shrink-0 lg:w-28" aria-label="Beranda Member">
                @include('partials.brand-logo', ['variant' => 'full'])
            </a>
            <nav aria-label="Menu member utama" class="hidden items-center gap-1 lg:flex">
                @foreach ($navItems as $item)
                    @php($active = request()->routeIs($item['active'] ?? $item['route']))
                    <a
                        href="{{ route($item['route']) }}"
                        @if ($active) aria-current="page" @endif
                        @class([
                            'inline-flex min-h-11 items-center gap-2 rounded-lg border-b-2 px-4 py-2 text-sm',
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
            </nav>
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
        <main class="relative mx-auto flex w-full max-w-md flex-col gap-6 px-4 py-6 lg:max-w-7xl lg:px-6">
            {{ $slot }}
        </main>
    </div>
    <nav
        aria-label="Menu member"
        class="sticky bottom-0 z-(--wulita-z-sticky) border-t border-wulita-border
            bg-wulita-surface-warm lg:hidden"
    >
        <div
            class="mx-auto grid min-h-(--wulita-bottom-nav-height) w-full max-w-md grid-cols-4 gap-1 px-2 py-2"
        >
            @foreach ($navItems as $item)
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

@props([
    'title',
    'description' => null,
])

<header {{ $attributes->class('flex flex-col gap-3 md:flex-row md:items-center md:justify-between') }}>
    <div class="min-w-0">
        <h1 class="text-xl font-semibold text-wulita-dark md:text-2xl">{{ $title }}</h1>
        @if ($description)
            <p class="text-sm text-wulita-text-secondary">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</header>

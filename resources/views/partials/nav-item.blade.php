@php($active = request()->routeIs($item['route']))

<a
    href="{{ route($item['route']) }}"
    aria-label="{{ $item['label'] }}"
    @if ($active) aria-current="page" @endif
    @class([
        'group relative flex min-h-11 min-w-11 items-center gap-3 rounded-lg border-l-4 px-3 text-sm',
        'md:justify-center xl:justify-start' => $rail,
        'border-wulita-primary bg-wulita-primary-soft font-semibold text-wulita-primary-active' => $active,
        'border-transparent text-wulita-text-secondary' => ! $active,
        'hover:bg-wulita-primary-soft hover:text-wulita-dark' => ! $active,
    ])
>
    <x-dynamic-component :component="'ui.icons.' . $item['icon']" class="size-5 shrink-0" />
    <span @class(['truncate', 'md:hidden xl:inline' => $rail])>{{ $item['label'] }}</span>
    @if ($rail)
        {{-- Tooltip label hanya untuk icon rail tablet; nama aksesibel sudah dari aria-label. --}}
        <span
            aria-hidden="true"
            class="pointer-events-none absolute left-full top-1/2 z-(--wulita-z-dropdown) ml-2 hidden -translate-y-1/2
                whitespace-nowrap rounded-lg border border-wulita-border bg-wulita-surface px-2 py-1 text-xs
                font-normal text-wulita-dark md:group-hover:block md:group-focus-visible:block
                xl:group-hover:hidden xl:group-focus-visible:hidden"
        >{{ $item['label'] }}</span>
    @endif
</a>

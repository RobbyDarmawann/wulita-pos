@props(['icon' => null])

<div
    {{ $attributes->class([
        'flex flex-col items-center gap-3 rounded-xl border border-wulita-border bg-wulita-surface',
        'px-4 py-10 text-center',
    ]) }}
>
    @if ($icon)
        <x-dynamic-component :component="'ui.icons.' . $icon" class="size-5 text-wulita-text-secondary" />
    @else
        {{-- Ilustrasi bawaan: gelang manik (aset merek Wulita); dekoratif sehingga alt dikosongkan. --}}
        <img
            src="{{ asset('images/elemen/gelang-manik.svg') }}"
            width="240"
            height="240"
            alt=""
            decoding="async"
            class="aspect-square w-24"
        >
    @endif
    <p class="max-w-prose text-sm text-wulita-dark">{{ $slot }}</p>
    @isset($action)
        <div>{{ $action }}</div>
    @endisset
</div>

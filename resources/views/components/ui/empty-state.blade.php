@props(['icon' => 'inbox'])

<div
    {{ $attributes->class([
        'flex flex-col items-center gap-3 rounded-xl border border-wulita-border bg-wulita-surface',
        'px-4 py-10 text-center',
    ]) }}
>
    <x-dynamic-component :component="'ui.icons.' . $icon" class="size-5 text-wulita-text-secondary" />
    <p class="max-w-prose text-sm text-wulita-dark">{{ $slot }}</p>
    @isset($action)
        <div>{{ $action }}</div>
    @endisset
</div>

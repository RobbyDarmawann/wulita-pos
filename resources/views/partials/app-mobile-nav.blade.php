{{-- HP (< md): top bar ringkas + drawer menu (R3). --}}
<header
    class="flex h-(--wulita-header-height) shrink-0 items-center justify-between border-b border-wulita-border
        bg-wulita-surface-warm px-4 md:hidden"
>
    <span class="text-base font-semibold text-wulita-dark">Wulita Handmade</span>
    <x-ui.button
        variant="ghost"
        aria-label="Buka menu"
        aria-controls="menu-ponsel"
        x-bind:aria-expanded="menuOpen"
        x-on:click="menuOpen = true"
    >
        <x-ui.icons.bars-3 class="size-5" />
    </x-ui.button>
</header>

<template x-if="menuOpen">
    <div class="md:hidden" x-on:keydown.escape.window="menuOpen = false">
        <div class="fixed inset-0 z-(--wulita-z-drawer) bg-wulita-dark/40" x-on:click="menuOpen = false"></div>
        <nav
            id="menu-ponsel"
            aria-label="Menu utama"
            x-init="$nextTick(() => $el.querySelector('button')?.focus())"
            class="fixed inset-y-0 left-0 z-(--wulita-z-drawer) flex w-72 max-w-full flex-col gap-1 overflow-y-auto
                border-r border-wulita-border bg-wulita-surface-warm p-3"
        >
            <div class="flex items-center justify-between gap-2 pb-2">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-wulita-dark">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-wulita-text-secondary">{{ auth()->user()->role->label() }}</p>
                </div>
                <x-ui.button variant="ghost" aria-label="Tutup menu" x-on:click="menuOpen = false">
                    <x-ui.icons.x-mark class="size-5" />
                </x-ui.button>
            </div>
            @foreach ($items as $item)
                @include('partials.nav-item', ['item' => $item, 'rail' => false])
            @endforeach
            <div class="mt-auto border-t border-wulita-border pt-2">
                @include('partials.logout-form', ['rail' => false])
            </div>
        </nav>
    </div>
</template>

{{-- Sidebar penuh di laptop (xl), icon rail di tablet (md–lg), tidak tampil di HP (R3). --}}
<aside class="hidden shrink-0 flex-col border-r border-wulita-border bg-wulita-surface-warm md:flex md:w-20 xl:w-64">
    <div class="flex items-center justify-center border-b border-wulita-border p-3">
        @include('partials.brand-logo', ['variant' => 'sidebar'])
    </div>
    <nav aria-label="Menu utama" class="flex flex-1 flex-col gap-1 p-2 xl:p-3">
        @foreach ($items as $item)
            @include('partials.nav-item', ['item' => $item, 'rail' => true])
        @endforeach
    </nav>
    <div class="flex flex-col gap-2 border-t border-wulita-border p-2 xl:p-3">
        <div class="hidden min-w-0 px-2 xl:block">
            <p class="truncate text-sm font-medium text-wulita-dark">{{ auth()->user()->name }}</p>
            <p class="text-xs text-wulita-text-secondary">{{ auth()->user()->role->label() }}</p>
        </div>
        @include('partials.logout-form', ['rail' => true])
    </div>
</aside>

@props([
    'products',
    'categories',
    'search' => '',
    'categoryFilter' => '',
    'showExactStock' => false,
    'detailRoute' => null,
    'gridClass' => 'grid-cols-2 gap-3',
    'emptyActionLabel' => null,
    'emptyActionHref' => null,
])

<div class="flex flex-col gap-6">
    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
        <x-ui.input
            label="Cari Produk"
            name="search"
            type="search"
            wire:model.live.debounce.300ms="search"
            maxlength="100"
            placeholder="Ketik nama produk…"
        />
        <x-ui.select
            label="Kategori"
            name="categoryFilter"
            placeholder="Semua Kategori"
            :options="$categories"
            wire:model.live="categoryFilter"
        />
    </div>

    <p
        wire:loading.delay
        wire:target="search,categoryFilter,resetFilters,previousPage,nextPage"
        class="text-sm text-wulita-text-secondary"
    >Memuat data…</p>

    @if ($products->isEmpty())
        <x-ui.empty-state>
            @if ($search !== '' || $categoryFilter !== '')
                Tidak ada produk yang cocok dengan pencarian atau kategori yang dipilih.
                <x-slot:action>
                    <x-ui.button variant="secondary" wire:click="resetFilters" target="resetFilters">
                        Tampilkan Semua Produk
                    </x-ui.button>
                </x-slot:action>
            @else
                Belum ada produk di katalog saat ini. Silakan periksa kembali nanti.
                @if ($emptyActionLabel && $emptyActionHref)
                    <x-slot:action>
                        <x-ui.button variant="secondary" :href="$emptyActionHref">
                            {{ $emptyActionLabel }}
                        </x-ui.button>
                    </x-slot:action>
                @endif
            @endif
        </x-ui.empty-state>
    @else
        <div class="grid {{ $gridClass }}">
            @foreach ($products as $product)
                @php
                    $totalStock = $product->totalStock();
                    $stockBadge = $product->catalogStockStatus();
                @endphp
                <x-ui.card class="flex min-w-0 flex-col gap-2">
                    @if ($detailRoute)
                        <a
                            href="{{ route($detailRoute, $product->slug) }}"
                            aria-label="Lihat detail {{ $product->name }}"
                            class="block rounded-lg"
                        >
                            @include('partials.image-thumb', [
                                'src' => $product->thumbnailUrl(),
                                'alt' => $product->name,
                                'size' => 'card',
                            ])
                        </a>
                    @else
                        @include('partials.image-thumb', [
                            'src' => $product->thumbnailUrl(),
                            'alt' => $product->name,
                            'size' => 'card',
                        ])
                    @endif

                    <span class="truncate text-xs text-wulita-text-secondary">
                        {{ $product->category->name }}
                    </span>

                    <h2 class="line-clamp-2 break-words text-sm font-semibold text-wulita-dark">
                        @if ($detailRoute)
                            <a
                                href="{{ route($detailRoute, $product->slug) }}"
                                class="hover:text-wulita-primary-hover"
                            >
                                {{ $product->name }}
                            </a>
                        @else
                            {{ $product->name }}
                        @endif
                    </h2>

                    <div class="mt-auto flex flex-col pt-1">
                        @if ($product->hasDiscount())
                            <span class="whitespace-nowrap text-xs text-wulita-text-secondary line-through">
                                <x-ui.money :amount="$product->price" />
                            </span>
                        @endif
                        <span @class([
                            'whitespace-nowrap text-sm',
                            'font-bold text-wulita-primary-active' => $product->hasDiscount(),
                            'font-semibold text-wulita-dark' => ! $product->hasDiscount(),
                        ])>
                            <x-ui.money :amount="$product->finalPrice()" />
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-1 pt-1">
                        <x-ui.badge :value="$stockBadge" />
                        @if ($showExactStock)
                            <span class="text-xs text-wulita-text-secondary">
                                {{ $totalStock > 0 ? 'Stok ' . $totalStock : 'Stok habis' }}
                            </span>
                        @endif
                    </div>
                </x-ui.card>
            @endforeach
        </div>

        <x-ui.pagination :paginator="$products" :show-numbers="true" />
    @endif
</div>

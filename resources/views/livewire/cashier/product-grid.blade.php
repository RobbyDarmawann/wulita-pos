<section aria-labelledby="judul-produk" class="flex min-w-0 flex-col gap-1 md:min-h-0 md:flex-1">
    <h2 id="judul-produk" class="sr-only">Daftar produk</h2>

    <x-ui.input
        inline
        compact
        label="Cari produk"
        name="search"
        type="search"
        wire:model.live.debounce.300ms="search"
        x-on:focus-product-search.window="$el.focus()"
        maxlength="100"
        placeholder="Ketik awal nama produk…"
        autocomplete="off"
        autofocus
    />

    @if ($notice)
        <x-ui.alert variant="warning">{{ $notice }}</x-ui.alert>
    @endif

    <p wire:loading.delay wire:target="search,previousPage,nextPage" class="text-sm text-wulita-text-secondary">
        Memuat data…
    </p>

    <div class="flex flex-col gap-2 pr-1 md:min-h-0 md:flex-1 md:overflow-y-auto">
        @if ($products->isEmpty())
            <x-ui.empty-state icon="cube">
                @if (trim($search) !== '')
                    Tidak ada produk berawalan "{{ $search }}". Periksa ejaan atau kosongkan pencarian.
                    <x-slot:action>
                        <x-ui.button variant="secondary" wire:click="clearSearch" target="clearSearch">
                            Tampilkan Semua Produk
                        </x-ui.button>
                    </x-slot:action>
                @else
                    Belum ada produk di master data. Minta pemilik toko menambahkan produk terlebih dahulu.
                    <x-slot:action>
                        <x-ui.button variant="secondary" :href="route('kasir.shift')">
                            Kembali ke Shift
                        </x-ui.button>
                    </x-slot:action>
                @endif
            </x-ui.empty-state>
        @else
            <div class="grid grid-cols-2 gap-2 md:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5">
                @foreach ($products as $product)
                    @php
                        $stock = $product->totalStock();
                        $variantCount = $product->variants->count();
                    @endphp
                    <x-ui.button
                        variant="tile"
                        size="tile"
                        wire:click="selectProduct({{ $product->id }})"
                        wire:loading.attr="disabled"
                        wire:target="selectProduct"
                        :disabled="$stock <= 0"
                        :title="$product->name"
                        :aria-label="$product->name . ($stock <= 0 ? ', stok habis' : '')"
                    >
                        @include('partials.image-thumb', [
                            'src' => $product->thumbnailUrl(),
                            'alt' => '',
                            'size' => 'cashier',
                            'eager' => $loop->index < 6,
                        ])
                        <span
                            class="line-clamp-1 xl:line-clamp-2 break-words text-sm font-semibold
                                leading-5 text-wulita-dark"
                        >
                            {{ $product->name }}
                        </span>
                        <span
                            class="mt-auto flex flex-wrap items-baseline justify-between gap-x-1
                                border-t border-wulita-border pt-1"
                        >
                            <span class="whitespace-nowrap text-sm font-bold leading-5 text-wulita-primary-active">
                                <x-ui.money :amount="$product->finalPrice()" />
                            </span>
                            @if ($product->discount_price !== null)
                                <span class="whitespace-nowrap text-xs text-wulita-text-secondary line-through">
                                    <x-ui.money :amount="$product->price" />
                                </span>
                            @endif
                            <span class="whitespace-nowrap text-xs text-wulita-text-secondary">
                                @if ($stock <= 0)
                                    Stok habis
                                @elseif ($variantCount > 0)
                                    {{ $variantCount }} var · {{ $stock }}
                                @else
                                    Stok {{ $stock }}
                                @endif
                            </span>
                        </span>
                    </x-ui.button>
                @endforeach
            </div>
        @endif
    </div>

    @if ($products->hasPages())
        <div class="shrink-0 border-t border-wulita-border pt-1">
            <x-ui.pagination :paginator="$products" />
        </div>
    @endif

    <x-ui.confirm-modal
        name="pilih-varian"
        :title="$chooser ? 'Pilih varian: ' . $chooser['name'] : 'Pilih varian'"
        confirm-label="Pilih"
        cancel-label="Batal"
        wire:ignore.self
    >
        @if ($chooser)
            <div class="flex flex-col gap-2">
                @foreach ($chooser['variants'] as $variant)
                    <x-ui.button
                        variant="secondary"
                        size="lg"
                        class="w-full justify-between"
                        wire:click="selectVariant({{ $variant['id'] }})"
                        target="selectVariant"
                        :disabled="$variant['stock'] <= 0"
                    >
                        <span class="min-w-0 truncate">{{ $variant['name'] }}</span>
                        <span class="flex shrink-0 items-center gap-2">
                            <x-ui.money :amount="$variant['price']" />
                            <span class="text-xs">
                                {{ $variant['stock'] > 0 ? 'Stok ' . $variant['stock'] : 'Habis' }}
                            </span>
                        </span>
                    </x-ui.button>
                @endforeach
            </div>
        @endif
        <x-slot:confirm></x-slot:confirm>
    </x-ui.confirm-modal>
</section>

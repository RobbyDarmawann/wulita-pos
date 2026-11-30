<div class="flex flex-col gap-6">
    <x-ui.page-header title="Produk" description="Kelola daftar produk toko.">
        <x-slot:actions>
            <x-ui.button :href="route('pemilik.produk.tambah')">Tambah Produk</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($errorMessage)
        <x-ui.alert variant="danger">{{ $errorMessage }}</x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
        <x-ui.input
            label="Cari Produk"
            name="search"
            id="owner-product-search"
            type="search"
            wire:model.live.debounce.300ms="search"
            maxlength="100"
            placeholder="Cari nama produk…"
        />
        <x-ui.select
            label="Kategori"
            name="categoryFilter"
            id="owner-product-category"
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
                Belum ada produk. Tambahkan produk pertama untuk mulai berjualan.
                <x-slot:action>
                    <x-ui.button variant="secondary" :href="route('pemilik.produk.tambah')">
                        Tambah Produk Pertama
                    </x-ui.button>
                </x-slot:action>
            @endif
        </x-ui.empty-state>
    @else
        <x-ui.table :columns="[
            'Foto',
            'Produk',
            'Kategori',
            ['label' => 'Harga', 'align' => 'right'],
            ['label' => 'Stok', 'align' => 'right'],
            'Status',
            'Aksi',
        ]">
            @foreach ($products as $product)
                @php
                    $stockStatus = $product->stockStatus();
                    $totalStock = $product->totalStock();
                @endphp
                <tr class="hover:bg-wulita-primary-softer">
                    <td class="px-4 py-3">
                        @include('partials.image-thumb', [
                            'src' => $product->thumbnailUrl(),
                            'alt' => $product->name,
                            'size' => 'sm',
                        ])
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex min-w-0 flex-col">
                            <span class="truncate font-medium text-wulita-dark">{{ $product->name }}</span>
                            @if ($product->is_redeemable)
                                <span class="text-xs font-medium text-wulita-primary-hover">
                                    Bisa ditukar poin ({{ $product->point_price }} poin)
                                </span>
                            @endif
                        </div>
                    </td>
                    <td class="px-4 py-3 text-wulita-text-secondary">{{ $product->category->name }}</td>
                    <td class="px-4 py-3 text-right">
                        @if ($product->discount_price)
                            <span class="text-xs text-wulita-text-secondary line-through">
                                <x-ui.money :amount="$product->price" />
                            </span>
                            <br>
                        @endif
                        <x-ui.money :amount="$product->finalPrice()" />
                    </td>
                    <td class="px-4 py-3 text-right">{{ $totalStock }}</td>
                    <td class="px-4 py-3">
                        <x-ui.badge :value="$stockStatus" />
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex gap-2">
                            <x-ui.button variant="ghost" size="md"
                                :href="route('pemilik.produk.ubah', $product)">
                                Ubah
                            </x-ui.button>
                            <x-ui.button variant="ghost" size="md"
                                wire:click="confirmDelete({{ $product->id }})" target="confirmDelete">
                                Hapus
                            </x-ui.button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <x-ui.pagination :paginator="$products" />
    @endif

    <x-ui.confirm-modal
        name="delete-product"
        title="Hapus Produk"
        confirm-label="Hapus Produk"
        confirm-action="delete"
        wire:ignore.self
    >
        Yakin ingin menghapus produk ini? Data varian produk juga akan terhapus.
    </x-ui.confirm-modal>
</div>

<div>
    <x-ui.page-header title="Produk" description="Kelola daftar produk toko.">
        <x-slot:actions>
            <x-ui.button :href="route('pemilik.produk.tambah')">Tambah Produk</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($errorMessage)
        <x-ui.alert variant="danger">{{ $errorMessage }}</x-ui.alert>
    @endif

    {{-- Filter & Pencarian --}}
    <div class="flex flex-col gap-3 md:flex-row">
        <div class="flex-1">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama produk…"
                class="h-11 w-full rounded-lg border border-wulita-text-secondary bg-wulita-surface px-3 text-sm text-wulita-dark placeholder:text-wulita-text-secondary"
            >
        </div>
        <select
            wire:model.live="categoryFilter"
            class="h-11 rounded-lg border border-wulita-text-secondary bg-wulita-surface px-3 text-sm text-wulita-dark"
        >
            <option value="">Semua Kategori</option>
            @foreach ($categories as $id => $name)
                <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
        </select>
    </div>

    @if ($products->isEmpty())
        <x-ui.empty-state>
            @if ($search || $categoryFilter)
                Tidak ada produk yang cocok dengan pencarian atau filter.
            @else
                Belum ada produk. Tambahkan produk pertama untuk mulai berjualan.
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
                                <x-ui.badge variant="bronze" class="mt-1 w-fit">Bisa ditukar poin</x-ui.badge>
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
        confirm-label="Hapus"
        confirm-action="delete"
        wire:ignore.self
    >
        Yakin ingin menghapus produk ini? Data varian produk juga akan terhapus.
    </x-ui.confirm-modal>
</div>

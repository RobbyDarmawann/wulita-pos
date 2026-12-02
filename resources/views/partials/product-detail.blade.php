@props([
    'product', 'slides', 'variantOptions', 'selectedVariant', 'displayPrice',
    'displayOriginalPrice', 'displayStock', 'displayStockStatus', 'galleryConfig',
    'backRoute', 'isMember' => false,
])

<div class="flex flex-col gap-6">
    <div wire:ignore hidden>@vite('resources/js/modules/product-gallery.js')</div>

    <x-ui.page-header :title="$product->name" :description="$product->category->name">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route($backRoute)">Kembali ke Katalog</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div
        x-data="wulitaProductGallery($el)"
        data-gallery-config='@json($galleryConfig)'
        class="grid grid-cols-1 gap-6 lg:grid-cols-12"
    >
        <div class="lg:col-span-6">
            @include('partials.product-detail-gallery', ['slides' => $slides])
        </div>

        <div class="lg:col-span-6">
            <x-ui.card class="flex flex-col gap-4">
                <div class="flex flex-col gap-2">
                    <div class="flex flex-wrap items-baseline gap-2">
                        <span @class([
                            'whitespace-nowrap text-2xl font-semibold',
                            'text-wulita-primary-active' => $displayOriginalPrice !== null,
                            'text-wulita-dark' => $displayOriginalPrice === null,
                        ])>
                            <x-ui.money :amount="$displayPrice" />
                        </span>
                        @if ($displayOriginalPrice !== null)
                            <span class="whitespace-nowrap text-sm text-wulita-text-secondary line-through">
                                <x-ui.money :amount="$displayOriginalPrice" />
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge :value="$displayStockStatus" />
                        <span class="text-sm text-wulita-text-secondary">
                            {{ $displayStock > 0 ? 'Stok ' . $displayStock : 'Stok habis' }}
                        </span>
                        @if ($selectedVariant)
                            <span class="text-xs text-wulita-text-secondary">
                                · Varian {{ $selectedVariant['name'] }}
                            </span>
                        @elseif ($variantOptions !== [])
                            <span class="text-xs text-wulita-text-secondary">· Total semua varian</span>
                        @endif
                    </div>
                </div>

                @if ($variantOptions !== [])
                    <div class="flex flex-col gap-2 border-t border-wulita-border pt-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-base font-semibold text-wulita-dark">Pilih Varian</h2>
                            @if ($selectedVariant)
                                <x-ui.button variant="ghost" size="md" wire:click="selectVariant(null)"
                                    x-on:click="goToSlide(0)">Lihat Ringkasan Produk</x-ui.button>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-2" role="group" aria-label="Pilihan varian produk">
                            @foreach ($variantOptions as $variant)
                                @php($isSelected = $selectedVariant && $selectedVariant['id'] === $variant['id'])
                                <x-ui.button variant="secondary" wire:click="selectVariant({{ $variant['id'] }})"
                                    x-on:click="chooseVariant({{ $variant['id'] }})"
                                    :aria-pressed="$isSelected ? 'true' : 'false'"
                                    @class(['border-2 border-wulita-primary bg-wulita-primary-soft font-semibold'
                                        => $isSelected])
                                >{{ $variant['name'] }}</x-ui.button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="flex flex-col gap-2 border-t border-wulita-border pt-4">
                    <h2 class="text-base font-semibold text-wulita-dark">Deskripsi Produk</h2>
                    <p class="max-w-prose text-base text-wulita-dark">
                        {{ $product->description ?: 'Belum ada deskripsi untuk produk ini.' }}
                    </p>
                </div>

                @if ($variantOptions !== [])
                    <div class="flex flex-col gap-2 border-t border-wulita-border pt-4">
                        <h2 class="text-base font-semibold text-wulita-dark">Daftar Varian</h2>
                        <x-ui.table :columns="[
                            'Varian', ['label' => 'Harga', 'align' => 'right'], ['label' => 'Stok', 'align' => 'right'],
                        ]">
                            @foreach ($variantOptions as $variant)
                                @php($isRowSelected = $selectedVariant && $selectedVariant['id'] === $variant['id'])
                                <tr @class([
                                    'bg-wulita-primary-soft font-semibold' => $isRowSelected,
                                    'hover:bg-wulita-primary-softer' => ! $isRowSelected,
                                ])>
                                    <td class="px-4 py-3 text-wulita-dark">{{ $variant['name'] }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap text-wulita-dark"><x-ui.money
                                        :amount="$variant['price']" /></td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap text-wulita-text-secondary">
                                        {{ $variant['stock'] > 0 ? 'Stok ' . $variant['stock'] : 'Stok habis' }}
                                    </td>
                                </tr>
                            @endforeach
                        </x-ui.table>
                    </div>
                @endif

                <div class="flex flex-col gap-3 border-t border-wulita-border pt-4">
                    @if ($isMember && $product->is_redeemable)
                        <div class="flex flex-col gap-2 rounded-lg border border-wulita-border
                            bg-wulita-primary-softer p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-base font-semibold text-wulita-dark">Penukaran Poin Member</h2>
                                <x-ui.badge :value="$product->min_level" />
                            </div>
                            <p class="text-sm text-wulita-dark">
                                Dapat ditukar dengan <strong>{{ $product->point_price }} poin</strong>
                                (level minimum {{ $product->min_level->label() }}).
                            </p>
                            <div><x-ui.button variant="primary" :href="route('member.penukaran')">Buka Penukaran
                                Poin</x-ui.button></div>
                        </div>
                    @elseif ($isMember)
                        <p class="text-sm text-wulita-text-secondary">
                            Pembelian produk dilayani langsung di toko fisik Wulita Handmade Gorontalo.
                        </p>
                    @else
                        <p class="text-sm text-wulita-text-secondary">
                            Pembelian produk dilayani langsung di toko fisik Wulita Handmade Gorontalo.
                            Penukaran poin hanya tersedia untuk member terdaftar.
                        </p>
                        @if ($product->is_redeemable)
                            <p class="text-sm text-wulita-dark">
                                Tersedia untuk penukaran <strong>{{ $product->point_price }} poin</strong>
                                (level minimum {{ $product->min_level->label() }}).
                            </p>
                        @endif
                        <div><x-ui.button variant="secondary" :href="route('login')">Masuk untuk Penukaran
                            Poin</x-ui.button></div>
                    @endif
                </div>
            </x-ui.card>
        </div>
    </div>
</div>

<div class="flex flex-col gap-6">
    <x-ui.page-header
        title="Katalog Produk"
        description="Lihat produk kerajinan Wulita Handmade beserta ketersediaan stok di toko."
    />

    @include('partials.catalog-browser', [
        'products' => $products,
        'categories' => $categories,
        'search' => $search,
        'categoryFilter' => $categoryFilter,
        'showExactStock' => true,
        'detailRoute' => 'member.katalog.detail',
        'gridClass' => 'grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-4',
        'emptyActionLabel' => 'Kembali ke Beranda',
        'emptyActionHref' => route('member.beranda'),
    ])
</div>

<div class="flex flex-col gap-6">
    <x-ui.page-header
        title="Katalog Produk"
        description="Koleksi kerajinan tangan Wulita Handmade yang tersedia di toko fisik kami."
    />

    @include('partials.catalog-browser', [
        'products' => $products,
        'categories' => $categories,
        'search' => $search,
        'categoryFilter' => $categoryFilter,
        'showExactStock' => true,
        'detailRoute' => 'produk.detail',
        'gridClass' => 'grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4',
        'emptyActionLabel' => 'Masuk Akun',
        'emptyActionHref' => route('login'),
    ])
</div>

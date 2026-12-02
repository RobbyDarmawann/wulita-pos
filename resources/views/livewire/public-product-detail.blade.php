@include('partials.product-detail', [
    'product' => $product,
    'slides' => $slides,
    'variantOptions' => $variantOptions,
    'selectedVariant' => $selectedVariant,
    'displayPrice' => $displayPrice,
    'displayOriginalPrice' => $displayOriginalPrice,
    'displayStock' => $displayStock,
    'displayStockStatus' => $displayStockStatus,
    'galleryConfig' => $galleryConfig,
    'backRoute' => 'home',
    'isMember' => false,
])

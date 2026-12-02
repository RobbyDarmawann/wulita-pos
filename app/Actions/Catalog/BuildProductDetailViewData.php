<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\StockStatus;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\SaleCalculator;

// Menyusun data galeri, varian, serta harga dan stok aktif dari server untuk detail produk tamu & member (DRY, K16).
class BuildProductDetailViewData
{
    public function __construct(
        private readonly SaleCalculator $calculator,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(Product $product, ?int $selectedVariantId = null): array
    {
        $product->load([
            'category:id,name',
            'variants' => fn ($query) => $query
                ->select(['id', 'product_id', 'name', 'price', 'image', 'stock'])
                ->orderBy('name'),
        ]);

        [$slides, $variantSlideMap] = $this->buildSlides($product);
        $variantOptions = $this->buildVariantOptions($product, $variantSlideMap);
        $selectedVariant = $this->findSelectedVariant($variantOptions, $selectedVariantId);
        $display = $this->resolveDisplay($product, $selectedVariant);

        return [
            'product' => $product,
            'slides' => $slides,
            'variantOptions' => $variantOptions,
            'selectedVariant' => $selectedVariant,
            ...$display,
            'galleryConfig' => [
                'initialSlide' => $display['activeSlideIndex'],
                'initialVariantId' => $selectedVariant['id'] ?? null,
                'slideCount' => count($slides),
                'variantSlides' => $variantSlideMap,
            ],
        ];
    }

    /**
     * @return array{0: list<array<string, mixed>>, 1: array<int, int>}
     */
    private function buildSlides(Product $product): array
    {
        $slides = [[
            'label' => $product->name,
            'imageUrl' => $product->imageUrl(),
            'thumbUrl' => $product->thumbnailUrl(),
            'alt' => $product->name,
            'variantId' => null,
        ]];
        $variantSlideMap = [];

        foreach ($product->variants as $variant) {
            if ($variant->image !== null) {
                $variantSlideMap[$variant->id] = count($slides);
                $slides[] = [
                    'label' => $variant->name,
                    'imageUrl' => $variant->imageUrl(),
                    'thumbUrl' => $variant->thumbnailUrl(),
                    'alt' => $product->name . ' — ' . $variant->name,
                    'variantId' => $variant->id,
                ];
            } else {
                // Varian tanpa foto otomatis menampilkan foto produk utama pada slide 0.
                $variantSlideMap[$variant->id] = 0;
            }
        }

        return [$slides, $variantSlideMap];
    }

    /**
     * @param  array<int, int>  $variantSlideMap
     * @return list<array<string, mixed>>
     */
    private function buildVariantOptions(Product $product, array $variantSlideMap): array
    {
        return $product->variants->map(function (ProductVariant $variant) use ($product, $variantSlideMap): array {
            $inheritsDiscount = $variant->price === null && $product->hasDiscount();

            return [
                'id' => $variant->id,
                'name' => $variant->name,
                'price' => $this->calculator->unitPrice($product, $variant),
                'originalPrice' => $inheritsDiscount ? $product->price : null,
                'stock' => $variant->stock,
                'stockStatus' => StockStatus::forCatalog($variant->stock),
                'slideIndex' => $variantSlideMap[$variant->id] ?? 0,
            ];
        })->values()->all();
    }

    /**
     * @param  list<array<string, mixed>>  $variantOptions
     * @return array<string, mixed>|null
     */
    private function findSelectedVariant(array $variantOptions, ?int $selectedVariantId): ?array
    {
        if ($selectedVariantId === null) {
            return null;
        }

        foreach ($variantOptions as $option) {
            if ($option['id'] === $selectedVariantId) {
                return $option;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>|null  $selectedVariant
     * @return array<string, mixed>
     */
    private function resolveDisplay(Product $product, ?array $selectedVariant): array
    {
        if ($selectedVariant !== null) {
            return [
                'displayPrice' => $selectedVariant['price'],
                'displayOriginalPrice' => $selectedVariant['originalPrice'],
                'displayStock' => $selectedVariant['stock'],
                'displayStockStatus' => $selectedVariant['stockStatus'],
                'activeSlideIndex' => $selectedVariant['slideIndex'],
            ];
        }

        return [
            'displayPrice' => $product->finalPrice(),
            'displayOriginalPrice' => $product->hasDiscount() ? $product->price : null,
            'displayStock' => $product->totalStock(),
            'displayStockStatus' => $product->catalogStockStatus(),
            'activeSlideIndex' => 0,
        ];
    }
}

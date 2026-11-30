<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Media\DeleteStoredImage;
use App\Actions\Media\StoreImage;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

// Simpan/perbarui produk dalam transaksi (K8).
class SaveProduct
{
    public function __construct(
        private readonly MakeUniqueSlug $makeSlug,
        private readonly StoreImage $storeImage,
        private readonly DeleteStoredImage $deleteImage,
        private readonly SetStock $setStock,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?UploadedFile $image = null, ?Product $product = null): Product
    {
        return DB::transaction(function () use ($data, $image, $product): Product {
            $product ??= new Product();
            $this->fillAttributes($product, $data);

            if ($image) {
                if ($product->image) {
                    $this->deleteImage->execute($product->image);
                }
                $product->image = $this->storeImage->execute($image, 'products');
            }

            $product->save();

            // Stok hanya untuk produk tanpa varian; lewat Action khusus (K5, K9).
            if (isset($data['stock']) && ! $product->hasVariants()) {
                $this->setStock->execute($product, (int) $data['stock']);
            }

            return $product;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fillAttributes(Product $product, array $data): void
    {
        $product->category_id = $data['category_id'];
        $product->name = $data['name'];
        $product->slug = $this->makeSlug->execute($data['name'], Product::class, $product->id);
        $product->description = $data['description'] ?? null;
        $product->price = (int) $data['price'];
        $product->discount_price = isset($data['discount_price']) && $data['discount_price'] !== ''
            ? (int) $data['discount_price']
            : null;

        $product->is_redeemable = (bool) ($data['is_redeemable'] ?? false);
        $product->point_price = $product->is_redeemable ? (int) ($data['point_price'] ?? 0) : null;
        $product->min_level = $data['min_level'] ?? 'bronze';
    }
}

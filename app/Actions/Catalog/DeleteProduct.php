<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Media\DeleteStoredImage;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

// Hapus produk beserta gambar dan variannya (K8).
class DeleteProduct
{
    public function __construct(
        private readonly DeleteStoredImage $deleteImage,
    ) {
    }

    public function execute(Product $product): void
    {
        DB::transaction(function () use ($product) {
            if ($product->image) {
                $this->deleteImage->execute($product->image);
            }
            // Varian terhapus otomatis lewat cascadeOnDelete di migrasi.
            $product->delete();
        });
    }
}

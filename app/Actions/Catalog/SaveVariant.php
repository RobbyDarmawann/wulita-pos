<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

// Simpan/perbarui varian produk; stok lewat SetStock (K5, K9).
class SaveVariant
{
    public function __construct(
        private readonly SetStock $setStock,
    ) {
    }

    /**
     * @param array{name: string, price: int|null, stock: int} $data
     */
    public function execute(array $data, int $productId, ?ProductVariant $variant = null): ProductVariant
    {
        return DB::transaction(function () use ($data, $productId, $variant) {
            $variant ??= new ProductVariant();
            $variant->product_id = $productId;
            $variant->name = $data['name'];
            $variant->price = isset($data['price']) && $data['price'] !== '' && $data['price'] !== null
                ? (int) $data['price']
                : null;
            $variant->save();

            $this->setStock->execute($variant, (int) $data['stock']);

            return $variant;
        });
    }
}

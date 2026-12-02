<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Media\DeleteStoredImage;
use App\Models\Product;
use App\Models\Redemption;
use App\Models\TransactionItem;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// Hapus produk beserta gambar dan variannya bila belum pernah terjual/ditukar (K8, keputusan FK opsi 1).
class DeleteProduct
{
    public function __construct(
        private readonly DeleteStoredImage $deleteImage,
    ) {
    }

    public function execute(Product $product): void
    {
        $this->ensureDeletable($product);
        $imagePaths = array_values(array_filter([
            $product->image,
            ...$product->variants()->whereNotNull('image')->pluck('image')->all(),
        ]));

        try {
            DB::transaction(function () use ($product): void {
                // Varian terhapus otomatis lewat cascadeOnDelete di migrasi.
                $product->delete();
            });
        } catch (QueryException) {
            throw new DomainException(
                "Produk \"{$product->name}\" sudah tercatat pada riwayat penjualan dan tidak dapat dihapus.",
            );
        }

        foreach ($imagePaths as $imagePath) {
            $this->deleteImage->execute($imagePath);
        }
    }

    private function ensureDeletable(Product $product): void
    {
        if (TransactionItem::query()->where('product_id', $product->id)->exists()) {
            throw new DomainException(
                "Produk \"{$product->name}\" sudah tercatat pada riwayat penjualan dan tidak dapat dihapus.",
            );
        }

        if (Redemption::query()->where('product_id', $product->id)->exists()) {
            throw new DomainException(
                "Produk \"{$product->name}\" sudah tercatat pada riwayat penukaran poin dan tidak dapat dihapus.",
            );
        }
    }
}

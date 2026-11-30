<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Media\DeleteStoredImage;
use App\Models\Category;
use App\Models\Redemption;
use App\Models\TransactionItem;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// Hapus kategori beserta gambarnya bila tidak memuat produk berhistori transaksi/penukaran (K8, FK opsi 1).
class DeleteCategory
{
    public function __construct(
        private readonly DeleteStoredImage $deleteImage,
    ) {
    }

    public function execute(Category $category): void
    {
        $this->ensureDeletable($category);
        $imagePath = $category->image;

        try {
            DB::transaction(function () use ($category): void {
                $category->delete();
            });
        } catch (QueryException) {
            throw new DomainException(
                "Kategori \"{$category->name}\" memuat produk yang sudah pernah terjual "
                . 'dan tidak dapat dihapus.',
            );
        }

        if ($imagePath) {
            $this->deleteImage->execute($imagePath);
        }
    }

    private function ensureDeletable(Category $category): void
    {
        if (TransactionItem::query()->whereIn('product_id', $category->products()->select('id'))->exists()) {
            throw new DomainException(
                "Kategori \"{$category->name}\" memuat produk yang sudah pernah terjual "
                . 'dan tidak dapat dihapus.',
            );
        }

        if (Redemption::query()->whereIn('product_id', $category->products()->select('id'))->exists()) {
            throw new DomainException(
                "Kategori \"{$category->name}\" memuat produk pada riwayat penukaran poin "
                . 'dan tidak dapat dihapus.',
            );
        }
    }
}

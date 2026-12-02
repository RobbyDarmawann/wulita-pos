<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Media\DeleteStoredImage;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

// Hapus varian produk beserta berkas foto tersimpannya (K8).
class DeleteVariant
{
    public function __construct(
        private readonly DeleteStoredImage $deleteImage,
    ) {
    }

    public function execute(ProductVariant $variant): void
    {
        $imagePath = $variant->image;

        DB::transaction(function () use ($variant): void {
            $variant->delete();
        });

        if ($imagePath) {
            $this->deleteImage->execute($imagePath);
        }
    }
}

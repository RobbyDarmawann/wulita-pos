<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Media\DeleteStoredImage;
use App\Actions\Media\StoreImage;
use App\Models\ProductVariant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

// Simpan/perbarui varian produk beserta foto opsional; stok lewat SetStock (K5, K8, K9).
class SaveVariant
{
    public function __construct(
        private readonly SetStock $setStock,
        private readonly StoreImage $storeImage,
        private readonly DeleteStoredImage $deleteImage,
    ) {
    }

    /**
     * @param  array{name: string, price: int|string|null, stock: int|string}  $data
     */
    public function execute(
        array $data,
        int $productId,
        ?ProductVariant $variant = null,
        ?UploadedFile $image = null,
        bool $removeImage = false,
    ): ProductVariant {
        $oldImage = null;

        $saved = DB::transaction(
            function () use ($data, $productId, $variant, $image, $removeImage, &$oldImage): ProductVariant {
                $variant ??= new ProductVariant();
                $oldImage = $this->applyAttributes($variant, $data, $productId, $image, $removeImage);
                $variant->save();
                $this->setStock->execute($variant, (int) $data['stock']);

                return $variant;
            },
        );

        // Hapus berkas lama sesudah transaksi DB berhasil (K8).
        if ($oldImage) {
            $this->deleteImage->execute($oldImage);
        }

        return $saved;
    }

    /**
     * @param  array{name: string, price: int|string|null, stock: int|string}  $data
     */
    private function applyAttributes(
        ProductVariant $variant,
        array $data,
        int $productId,
        ?UploadedFile $image,
        bool $removeImage,
    ): ?string {
        $variant->product_id = $productId;
        $variant->name = $data['name'];
        $variant->price = isset($data['price']) && $data['price'] !== '' && $data['price'] !== null
            ? (int) $data['price']
            : null;

        if ($image !== null) {
            $oldImage = $variant->image;
            $variant->image = $this->storeImage->execute($image, 'variants');

            return $oldImage;
        }

        if ($removeImage && $variant->image) {
            $oldImage = $variant->image;
            $variant->image = null;

            return $oldImage;
        }

        return null;
    }
}

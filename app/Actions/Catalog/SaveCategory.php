<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Media\DeleteStoredImage;
use App\Actions\Media\StoreImage;
use App\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

// Simpan/perbarui kategori dalam transaksi (K8).
class SaveCategory
{
    public function __construct(
        private readonly MakeUniqueSlug $makeSlug,
        private readonly StoreImage $storeImage,
        private readonly DeleteStoredImage $deleteImage,
    ) {
    }

    /**
     * @param array{name: string} $data
     */
    public function execute(array $data, ?UploadedFile $image = null, ?Category $category = null): Category
    {
        return DB::transaction(function () use ($data, $image, $category) {
            $isNew = $category === null;
            $category ??= new Category();

            $category->name = $data['name'];
            $category->slug = $this->makeSlug->execute(
                $data['name'],
                Category::class,
                $category->id,
            );

            if ($image) {
                // Hapus gambar lama bila ada.
                if ($category->image) {
                    $this->deleteImage->execute($category->image);
                }
                $category->image = $this->storeImage->execute($image, 'categories');
            }

            $category->save();

            return $category;
        });
    }
}

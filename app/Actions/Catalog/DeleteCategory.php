<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Media\DeleteStoredImage;
use App\Models\Category;
use Illuminate\Support\Facades\DB;

// Hapus kategori beserta gambarnya (K8).
class DeleteCategory
{
    public function __construct(
        private readonly DeleteStoredImage $deleteImage,
    ) {
    }

    public function execute(Category $category): void
    {
        DB::transaction(function () use ($category) {
            if ($category->image) {
                $this->deleteImage->execute($category->image);
            }
            $category->delete();
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;

// Slug unik dari nama; dipakai kategori & produk (DRY: logika slug hanya di sini).
class MakeUniqueSlug
{
    public function execute(string $name, string $modelClass, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        /** @var Model $modelClass */
        while (
            $modelClass::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}

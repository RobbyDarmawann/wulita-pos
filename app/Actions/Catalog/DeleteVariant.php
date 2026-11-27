<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

// Hapus varian produk (K8).
class DeleteVariant
{
    public function execute(ProductVariant $variant): void
    {
        DB::transaction(function () use ($variant) {
            $variant->delete();
        });
    }
}

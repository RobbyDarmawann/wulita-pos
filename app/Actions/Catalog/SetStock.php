<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// Penulis stok absolut dari form pemilik; pengurangan karena penjualan lewat Sale\DecreaseStock (K9).
class SetStock
{
    public function execute(Model $model, int $stock): void
    {
        DB::transaction(function () use ($model, $stock) {
            $model->lockForUpdate()->find($model->id);
            $model->stock = $stock;
            $model->saveQuietly();
        });
    }
}

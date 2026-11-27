<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// Satu-satunya penulis kolom stock; mengunci baris agar dua kasir tidak menimpa (K9).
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

<?php

declare(strict_types=1);

namespace App\Actions\Media;

use App\Support\ThumbnailPath;
use Illuminate\Support\Facades\Storage;

// Hapus gambar asli + thumbnail (dipakai 4 tempat: kategori/produk simpan & hapus).
class DeleteStoredImage
{
    public function execute(string $path, string $disk = 'public'): void
    {
        Storage::disk($disk)->delete([
            $path,
            ThumbnailPath::derive($path),
        ]);
    }
}

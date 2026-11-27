<?php

declare(strict_types=1);

namespace App\Actions\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Simpan berkas gambar dengan nama acak via Storage + buat thumbnail (K11, 5B-3).
class StoreImage
{
    public function __construct(
        private readonly GenerateImageThumbnail $thumbnail,
    ) {
    }

    public function execute(UploadedFile $file, string $directory, string $disk = 'public'): string
    {
        // Nama acak dari server; nama asli klien tidak dipakai (K11).
        $path = $file->store($directory, $disk);

        $this->thumbnail->execute($path, $disk);

        return $path;
    }
}

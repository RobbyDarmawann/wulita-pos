<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Actions\Media\GenerateImageThumbnail;
use App\Support\ThumbnailPath;
use Illuminate\Support\Facades\Storage;

// Menyalin 3 foto sejenis dari foto-produk-asli/ ke disk publik beserta thumbnail WebP secara idempoten (5B-3).
class DemoProductPhotoSeeder
{
    /** @var array<string, string> */
    public const array PHOTO_MAP = [
        'kalung-liontin-tempurung-ukir' => 'products/1777298393486-allKalung.JPG',
        'gelang-tenun-hulontalo' => 'products/1777300037643-allGelang.JPG',
        'gantungan-kunci-miniatur-bele' => 'categories/1777406167608-Kategori_Gantungan.jpg',
    ];

    public function __construct(
        private readonly GenerateImageThumbnail $thumbnail,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function seedAvailablePhotos(?string $sourceRoot = null, string $disk = 'public'): array
    {
        $root = $sourceRoot ?? base_path('foto-produk-asli');

        if (! is_dir($root)) {
            return [];
        }

        $stored = [];

        foreach (self::PHOTO_MAP as $slug => $relativePath) {
            $path = $this->copySingle($root . DIRECTORY_SEPARATOR . $relativePath, $slug, $disk);
            if ($path !== null) {
                $stored[$slug] = $path;
            }
        }

        return $stored;
    }

    private function copySingle(string $sourcePath, string $slug, string $disk): ?string
    {
        if (! is_file($sourcePath)) {
            return null;
        }

        $extension = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));
        $targetPath = 'products/demo-' . $slug . '.' . $extension;
        $storage = Storage::disk($disk);

        if (! $storage->exists($targetPath)) {
            $bytes = file_get_contents($sourcePath);
            if ($bytes === false) {
                return null;
            }
            $storage->put($targetPath, $bytes);
        }

        if (! $storage->exists(ThumbnailPath::derive($targetPath))) {
            $this->thumbnail->execute($targetPath, $disk);
        }

        return $targetPath;
    }
}

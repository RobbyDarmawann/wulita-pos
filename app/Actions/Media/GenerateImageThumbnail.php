<?php

declare(strict_types=1);

namespace App\Actions\Media;

use App\Support\ThumbnailPath;
use Illuminate\Support\Facades\Storage;

// Thumbnail GD ≤100 KB; WebP bila didukung, JPEG cadangan (5B-3).
class GenerateImageThumbnail
{
    private const MAX_BYTES = 102400; // 100 KB
    private const MAX_WIDTH = 400;

    public function execute(string $storagePath, string $disk = 'public'): string
    {
        $thumbPath = ThumbnailPath::derive($storagePath);
        $absolutePath = Storage::disk($disk)->path($storagePath);

        $source = $this->createImageFromFile($absolutePath);

        if (! $source) {
            return $thumbPath;
        }

        $source = $this->resizeImage($source);
        $this->saveOptimized($source, Storage::disk($disk)->path($thumbPath));
        imagedestroy($source);

        return $thumbPath;
    }

    private function createImageFromFile(string $path): \GdImage|false
    {
        $info = @getimagesize($path);
        if (! $info) {
            return false;
        }

        return match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };
    }

    private function resizeImage(\GdImage $source): \GdImage
    {
        $width = imagesx($source);

        if ($width <= self::MAX_WIDTH) {
            return $source;
        }

        return imagescale($source, self::MAX_WIDTH);
    }

    private function saveOptimized(\GdImage $image, string $path): void
    {
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        // WebP lebih ringan; turunkan kualitas sampai ≤ 100 KB.
        $supportsWebp = function_exists('imagewebp') && (gd_info()['WebP Support'] ?? false);

        if ($supportsWebp) {
            foreach ([80, 60, 40] as $quality) {
                imagewebp($image, $path, $quality);
                if (filesize($path) <= self::MAX_BYTES) {
                    return;
                }
            }
        } else {
            // Cadangan JPEG.
            $path = preg_replace('/\.webp$/', '.jpg', $path);
            foreach ([75, 50, 30] as $quality) {
                imagejpeg($image, $path, $quality);
                if (filesize($path) <= self::MAX_BYTES) {
                    return;
                }
            }
        }
    }
}

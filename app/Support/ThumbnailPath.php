<?php

declare(strict_types=1);

namespace App\Support;

// Satu-satunya aturan turunan path thumbnail; dipakai Model & Action agar tidak duplikat.
class ThumbnailPath
{
    public static function derive(string $originalPath): string
    {
        $directory = dirname($originalPath);
        $filename = pathinfo($originalPath, PATHINFO_FILENAME);

        return $directory . '/thumbs/' . $filename . '.webp';
    }
}

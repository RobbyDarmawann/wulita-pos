<?php

namespace Tests\Feature\Catalog;

use App\Actions\Media\StoreImage;
use App\Support\ThumbnailPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ThumbnailTest extends TestCase
{
    use RefreshDatabase;

    public function test_thumbnail_is_generated_on_upload(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('product.jpg', 800, 600)->size(500);
        $storeImage = app(StoreImage::class);
        $path = $storeImage->execute($file, 'products');

        $thumbPath = ThumbnailPath::derive($path);
        Storage::disk('public')->assertExists($thumbPath);
    }

    public function test_thumbnail_is_within_size_limit(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('big.jpg', 1200, 900)->size(1500);
        $storeImage = app(StoreImage::class);
        $path = $storeImage->execute($file, 'products');

        $thumbPath = ThumbnailPath::derive($path);
        $size = Storage::disk('public')->size($thumbPath);

        // Thumbnail harus ≤ 100 KB.
        $this->assertLessThanOrEqual(102400, $size);
    }

    public function test_thumbnail_path_derivation(): void
    {
        $this->assertEquals(
            'products/thumbs/abc123.webp',
            ThumbnailPath::derive('products/abc123.jpg'),
        );
    }
}

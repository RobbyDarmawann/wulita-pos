<?php

namespace App\Models;

use App\Support\ThumbnailPath;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    // stock sengaja tidak di fillable; diubah lewat Action (K5).
    protected $fillable = [
        'product_id',
        'name',
        'price',
        'image',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'stock' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    // Harga efektif: harga khusus varian, atau harga produk induk.
    public function effectivePrice(): int
    {
        return $this->price ?? $this->product->price;
    }

    public function thumbnailUrl(): ?string
    {
        if (! $this->image) {
            return null;
        }

        return asset('storage/' . ThumbnailPath::derive($this->image));
    }

    public function imageUrl(): ?string
    {
        return $this->image
            ? asset('storage/' . $this->image)
            : null;
    }
}

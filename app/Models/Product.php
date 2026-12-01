<?php

namespace App\Models;

use App\Enums\Level;
use App\Enums\StockStatus;
use App\Support\ThumbnailPath;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    // stock, is_redeemable, point_price, min_level sengaja tidak di fillable; diubah lewat Action (K5).
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'discount_price',
        'image',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'discount_price' => 'integer',
            'stock' => 'integer',
            'is_redeemable' => 'boolean',
            'point_price' => 'integer',
            'min_level' => Level::class,
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function hasVariants(): bool
    {
        return $this->variants()->exists();
    }

    public function hasDiscount(): bool
    {
        return $this->discount_price !== null && $this->discount_price < $this->price;
    }

    public function finalPrice(): int
    {
        return $this->hasDiscount() ? (int) $this->discount_price : $this->price;
    }

    public function totalStock(): int
    {
        // Produk bervarian: stok = jumlah stok varian (RANCANGAN §5.6).
        if ($this->relationLoaded('variants')) {
            return $this->variants->isNotEmpty()
                ? (int) $this->variants->sum('stock')
                : $this->stock;
        }

        return $this->hasVariants()
            ? (int) $this->variants()->sum('stock')
            : $this->stock;
    }

    public function stockStatus(): StockStatus
    {
        return StockStatus::fromStock($this->totalStock());
    }

    public function catalogStockStatus(): StockStatus
    {
        return StockStatus::forCatalog($this->totalStock());
    }

    public function thumbnailUrl(): ?string
    {
        if (! $this->image) {
            return null;
        }

        $thumb = ThumbnailPath::derive($this->image);

        return asset('storage/' . $thumb);
    }

    public function imageUrl(): ?string
    {
        return $this->image
            ? asset('storage/' . $this->image)
            : null;
    }
}

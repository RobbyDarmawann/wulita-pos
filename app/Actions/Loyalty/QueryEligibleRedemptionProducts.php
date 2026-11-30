<?php

declare(strict_types=1);

namespace App\Actions\Loyalty;

use App\Models\Member;
use App\Models\Product;
use Illuminate\Support\Collection;

// Memisahkan pemfilteran produk hadiah layak tukar agar komponen penukaran kasir tetap tipis (Bagian 6).
class QueryEligibleRedemptionProducts
{
    /**
     * @return Collection<int, Product>
     */
    public function execute(Member $member): Collection
    {
        return Product::query()
            ->where('is_redeemable', true)
            ->where('point_price', '<=', $member->points_balance)
            ->select(['id', 'name', 'image', 'stock', 'point_price', 'min_level'])
            ->with('variants:id,product_id,name,stock')
            ->orderBy('point_price')
            ->orderBy('name')
            ->get()
            ->filter(fn (Product $p): bool => $member->level->meets($p->min_level) && $p->totalStock() > 0)
            ->values();
    }
}

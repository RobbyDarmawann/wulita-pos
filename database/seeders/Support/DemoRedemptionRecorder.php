<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Enums\RedemptionStatus;
use App\Models\Member;
use App\Models\PointHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Redemption;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use RuntimeException;

// Mencatat penukaran poin terpakai, menunggu, dan dibatalkan sesuai aturan Model B pada simulasi.
class DemoRedemptionRecorder
{
    private int $sequence = 0;

    /** @param array{product: Product, variant: ?ProductVariant} $sku */
    public function recordProcessed(Member $member, array $sku, User $cashier, CarbonImmutable $moment): Redemption
    {
        [$product, $variant, $points] = [$sku['product'], $sku['variant'], (int) $sku['product']->point_price];
        $this->assertEligible($member, $product, $variant, $points);

        $holder = $variant ?? $product;
        $holder->stock -= 1;
        $holder->save();

        $member->points_balance -= $points;
        $member->updated_at = $moment;
        $member->save();

        $redemption = $this->insertRedemption(
            $member,
            $product,
            $variant,
            $points,
            RedemptionStatus::Terpakai,
            $cashier,
            $moment->subMinutes(20),
            $moment,
        );
        $this->insertNegativeLedger($member, $redemption, $product->name, $points, $moment);

        return $redemption;
    }

    /** @param array{product: Product, variant: ?ProductVariant} $sku */
    public function recordVoucherOnly(
        Member $member,
        array $sku,
        RedemptionStatus $status,
        CarbonImmutable $moment,
    ): Redemption {
        [$product, $variant, $points] = [$sku['product'], $sku['variant'], (int) $sku['product']->point_price];
        $this->assertEligible($member, $product, $variant, $points);

        // Model B: voucher menunggu/dibatalkan tidak mengurangi poin, tidak mengurangi stok, tanpa buku besar.
        return $this->insertRedemption($member, $product, $variant, $points, $status, null, $moment, null);
    }

    private function assertEligible(Member $member, Product $product, ?ProductVariant $var, int $points): void
    {
        $holder = $var ?? $product;
        if (! $product->is_redeemable || $points <= 0) {
            throw new RuntimeException("Produk {$product->name} bukan produk penukaran poin.");
        }
        if (! $member->level->meets($product->min_level)) {
            throw new RuntimeException("Level {$member->name} belum memenuhi syarat {$product->name}.");
        }
        if ($member->points_balance < $points || $holder->stock < 1) {
            throw new RuntimeException("Saldo atau stok tidak cukup saat simulasi penukaran {$product->name}.");
        }
    }

    private function insertRedemption(
        Member $member,
        Product $product,
        ?ProductVariant $variant,
        int $points,
        RedemptionStatus $status,
        ?User $cashier,
        CarbonImmutable $createdAt,
        ?CarbonImmutable $processedAt,
    ): Redemption {
        $this->sequence++;
        $redemption = new Redemption();
        $redemption->forceFill([
            'code' => sprintf('WLT-DM%04d', $this->sequence),
            'member_id' => $member->id,
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'points_spent' => $points,
            'user_id' => $cashier?->id,
            'status' => $status,
            'processed_at' => $processedAt,
            'created_at' => $createdAt,
            'updated_at' => $processedAt ?? $createdAt,
        ])->save();

        return $redemption;
    }

    private function insertNegativeLedger(
        Member $member,
        Redemption $redemption,
        string $productName,
        int $points,
        CarbonImmutable $moment,
    ): void {
        $history = new PointHistory();
        $history->forceFill([
            'member_id' => $member->id,
            'transaction_id' => null,
            'redemption_id' => $redemption->id,
            'amount' => -$points,
            'description' => Str::limit("Tukar poin: {$productName}", 255, ''),
            'created_at' => $moment,
            'updated_at' => $moment,
        ])->save();
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Loyalty;

use App\Enums\RedemptionStatus;
use App\Models\Member;
use App\Models\Product;
use App\Models\Redemption;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

// Memvalidasi syarat dan membuat voucher menunggu WLT-XXXXXX tanpa memotong poin atau stok (Model B, K8, K13).
class CreateRedemption
{
    private const ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    private const CODE_LENGTH = 6;

    public function execute(Member $member, int $productId, ?int $variantId = null): Redemption
    {
        try {
            return DB::transaction(
                fn (): Redemption => $this->persistWaitingVoucher($member, $productId, $variantId),
            );
        } catch (UniqueConstraintViolationException) {
            throw new DomainException('Pembuatan voucher sedang padat. Silakan coba sekali lagi.');
        }
    }

    private function persistWaitingVoucher(Member $member, int $productId, ?int $variantId): Redemption
    {
        $freshMember = Member::query()->findOrFail($member->id);
        $product = Product::query()
            ->with('variants:id,product_id,name,stock')
            ->find($productId);

        if ($product === null || ! $product->is_redeemable || ($product->point_price ?? 0) <= 0) {
            throw new DomainException('Produk tidak tersedia untuk penukaran poin.');
        }

        $this->ensureMemberQualifies($freshMember, $product);
        $resolvedVariantId = $this->resolveAvailableVariant($product, $variantId);

        // Model B: poin dan stok TIDAK dipotong saat voucher dibuat, hanya saat diproses kasir.
        $redemption = new Redemption();
        $redemption->code = $this->generateUniqueCode();
        $redemption->member_id = $freshMember->id;
        $redemption->product_id = $product->id;
        $redemption->variant_id = $resolvedVariantId;
        $redemption->points_spent = (int) $product->point_price;
        $redemption->status = RedemptionStatus::Menunggu;
        $redemption->save();

        return $redemption;
    }

    private function ensureMemberQualifies(Member $member, Product $product): void
    {
        if (! $member->level->meets($product->min_level)) {
            throw new DomainException(
                "Produk \"{$product->name}\" membutuhkan minimal level {$product->min_level->label()}.",
            );
        }

        if ($member->points_balance < (int) $product->point_price) {
            throw new DomainException(
                "Saldo poin belum mencukupi (saldo {$member->points_balance} poin, "
                . "harga {$product->point_price} poin).",
            );
        }
    }

    private function resolveAvailableVariant(Product $product, ?int $variantId): ?int
    {
        if ($product->variants->isEmpty()) {
            if ($product->stock < 1) {
                throw new DomainException("Stok produk \"{$product->name}\" sedang habis.");
            }

            return null;
        }

        if ($variantId === null) {
            throw new DomainException("Pilih varian untuk produk \"{$product->name}\" terlebih dahulu.");
        }

        $variant = $product->variants->firstWhere('id', $variantId)
            ?? throw new DomainException('Varian produk yang dipilih tidak ditemukan.');

        if ($variant->stock < 1) {
            throw new DomainException("Stok varian \"{$variant->name}\" sedang habis.");
        }

        return $variant->id;
    }

    private function generateUniqueCode(): string
    {
        $maxIndex = strlen(self::ALPHABET) - 1;

        do {
            $suffix = '';
            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $suffix .= self::ALPHABET[random_int(0, $maxIndex)];
            }
            $code = 'WLT-' . $suffix;
        } while (Redemption::query()->where('code', $code)->exists());

        return $code;
    }
}

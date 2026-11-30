<?php

declare(strict_types=1);

namespace App\Actions\Loyalty;

use App\Actions\Sale\DecreaseStock;
use App\Enums\RedemptionStatus;
use App\Models\Member;
use App\Models\PointHistory;
use App\Models\Product;
use App\Models\Redemption;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Memproses penukaran di kasir secara atomik: kunci baris, periksa ulang 4 syarat, potong poin & stok (K8, K9, K13).
class ProcessRedemption
{
    public function __construct(
        private readonly DecreaseStock $decreaseStock,
    ) {
    }

    public function execute(int $redemptionId, User $cashier): Redemption
    {
        return DB::transaction(
            fn (): Redemption => $this->processLocked($redemptionId, $cashier),
            3,
        );
    }

    private function processLocked(int $redemptionId, User $cashier): Redemption
    {
        // Kunci redemption lalu member sebelum memeriksa ulang syarat agar klik ganda/balapan tertolak (K9, K13).
        $redemption = Redemption::query()->whereKey($redemptionId)->lockForUpdate()->firstOrFail();
        $this->ensureWaiting($redemption);

        $member = Member::query()->whereKey($redemption->member_id)->lockForUpdate()->firstOrFail();
        $product = Product::query()->whereKey($redemption->product_id)->lockForUpdate()->first();

        $this->ensureEligible($redemption, $member, $product);
        $this->decreaseStock->execute([[
            'product_id' => $product->id,
            'variant_id' => $redemption->variant_id,
            'qty' => 1,
        ]]);

        $this->deductMemberPoints($redemption, $member, $product->name);

        $redemption->user_id = $cashier->id;
        $redemption->status = RedemptionStatus::Terpakai;
        $redemption->processed_at = now();
        $redemption->save();

        return $redemption;
    }

    private function ensureWaiting(Redemption $redemption): void
    {
        if ($redemption->status === RedemptionStatus::Terpakai) {
            throw new DomainException(
                "Voucher {$redemption->code} sudah pernah diproses dan tidak dapat dipakai lagi.",
            );
        }

        if ($redemption->status === RedemptionStatus::Dibatalkan) {
            throw new DomainException(
                "Voucher {$redemption->code} sudah dibatalkan dan tidak dapat diproses.",
            );
        }
    }

    private function ensureEligible(Redemption $redemption, Member $member, ?Product $product): void
    {
        if ($product === null || ! $product->is_redeemable) {
            throw new DomainException('Produk pada voucher ini sudah tidak aktif untuk penukaran poin.');
        }

        if ($member->points_balance < $redemption->points_spent) {
            throw new DomainException(
                "Saldo poin member tidak mencukupi (tersisa {$member->points_balance} poin, "
                . "butuh {$redemption->points_spent} poin).",
            );
        }

        if (! $member->level->meets($product->min_level)) {
            throw new DomainException(
                "Level member ({$member->level->label()}) belum memenuhi syarat minimum "
                . "{$product->min_level->label()}.",
            );
        }
    }

    private function deductMemberPoints(Redemption $redemption, Member $member, string $productName): void
    {
        $member->points_balance -= $redemption->points_spent;
        $member->save();

        $history = new PointHistory();
        $history->member_id = $member->id;
        $history->redemption_id = $redemption->id;
        $history->amount = -$redemption->points_spent;
        $history->description = Str::limit("Tukar poin: {$productName}", 255, '');
        $history->save();
    }
}

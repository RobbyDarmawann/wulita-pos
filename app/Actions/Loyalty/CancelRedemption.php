<?php

declare(strict_types=1);

namespace App\Actions\Loyalty;

use App\Enums\RedemptionStatus;
use App\Models\Member;
use App\Models\Redemption;
use DomainException;
use Illuminate\Support\Facades\DB;

// Membatalkan voucher menunggu milik member tanpa mengubah saldo poin maupun stok (Model B, K8, K13).
class CancelRedemption
{
    public function execute(int $redemptionId, Member $member): Redemption
    {
        return DB::transaction(function () use ($redemptionId, $member): Redemption {
            // Kunci baris lebih dulu agar tidak berbenturan dengan kasir yang sedang memproses kode yang sama.
            $redemption = Redemption::query()->whereKey($redemptionId)->lockForUpdate()->firstOrFail();

            if ($redemption->member_id !== $member->id) {
                throw new DomainException('Voucher penukaran ini bukan milik akun Anda.');
            }

            if ($redemption->status !== RedemptionStatus::Menunggu) {
                throw new DomainException(
                    "Voucher {$redemption->code} sudah berstatus {$redemption->status->label()} "
                    . 'dan tidak dapat dibatalkan.',
                );
            }

            $redemption->status = RedemptionStatus::Dibatalkan;
            $redemption->save();

            return $redemption;
        }, 3);
    }
}

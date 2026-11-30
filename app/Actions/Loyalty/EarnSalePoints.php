<?php

declare(strict_types=1);

namespace App\Actions\Loyalty;

use App\Enums\Level;
use App\Models\Member;
use App\Models\PointHistory;
use App\Models\Transaction;

// Mengkreditkan poin belanja dan menaikkan level member secara atomik dengan kunci baris (K8, K9).
class EarnSalePoints
{
    /**
     * Wajib dipanggil di dalam DB::transaction penyimpanan penjualan.
     */
    public function execute(Transaction $transaction, Member $member): void
    {
        // Kunci baris member agar dua transaksi bersamaan tidak saling menimpa saldo dan total transaksi (K9).
        $lockedMember = Member::query()->whereKey($member->id)->lockForUpdate()->firstOrFail();

        // Hitung poin memakai level SEBELUM transaksi ini; benefit kenaikan level berlaku mulai transaksi berikutnya.
        $points = $lockedMember->level->calculateEarnedPoints($transaction->total);
        $transaction->points_earned = $points;
        $transaction->save();

        if ($points > 0) {
            $lockedMember->points_balance += $points;
            $this->recordLedger($lockedMember->id, $transaction, $points);
        }

        $lockedMember->total_transactions += 1;
        $lockedMember->level = $lockedMember->level->promoteTo(
            Level::fromTransactions($lockedMember->total_transactions),
        );
        $lockedMember->save();
    }

    private function recordLedger(int $memberId, Transaction $transaction, int $points): void
    {
        $history = new PointHistory();
        $history->member_id = $memberId;
        $history->transaction_id = $transaction->id;
        $history->redemption_id = null;
        $history->amount = $points;
        $history->description = "Poin belanja {$transaction->code}";
        $history->save();
    }
}

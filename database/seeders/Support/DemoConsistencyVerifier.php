<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Enums\Level;
use App\Enums\RedemptionStatus;
use App\Models\Member;
use App\Models\PointHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Redemption;
use App\Models\Shift;
use App\Models\Transaction;
use RuntimeException;

// Memverifikasi seluruh invarian buku besar poin, level, stok, dan penukaran sebelum transaksi di-commit.
class DemoConsistencyVerifier
{
    /**
     * @param  list<string>  $demoPhones
     * @return array<string, int|string>
     */
    public function verifyAndSummarize(array $demoPhones): array
    {
        $this->verifyMembers($demoPhones);
        $this->verifyStockNonNegativeAndLowStockPresent();
        $this->verifyRedemptions();

        $firstTx = Transaction::query()->orderBy('created_at')->first();
        $lastTx = Transaction::query()->orderByDesc('created_at')->first();

        return [
            'products' => Product::query()->count(),
            'variants' => ProductVariant::query()->count(),
            'members' => Member::query()->whereIn('phone', $demoPhones)->count(),
            'shifts' => Shift::query()->count(),
            'transactions' => Transaction::query()->count(),
            'total_revenue' => (int) Transaction::query()->sum('total'),
            'redemptions_processed' => Redemption::query()->where('status', RedemptionStatus::Terpakai)->count(),
            'redemptions_waiting' => Redemption::query()->where('status', RedemptionStatus::Menunggu)->count(),
            'redemptions_cancelled' => Redemption::query()->where('status', RedemptionStatus::Dibatalkan)->count(),
            'period_start' => $firstTx ? $firstTx->created_at->timezone('Asia/Makassar')->format('Y-m-d') : '-',
            'period_end' => $lastTx ? $lastTx->created_at->timezone('Asia/Makassar')->format('Y-m-d') : '-',
        ];
    }

    /**
     * @param  list<string>  $demoPhones
     */
    private function verifyMembers(array $demoPhones): void
    {
        $members = Member::query()->whereIn('phone', $demoPhones)->get();
        if ($members->count() !== count($demoPhones)) {
            throw new RuntimeException('Jumlah member demo tidak lengkap.');
        }

        foreach ($members as $member) {
            if ($member->points_balance < 0) {
                throw new RuntimeException("Saldo poin member {$member->phone} bernilai negatif.");
            }
            $ledgerSum = (int) PointHistory::query()->where('member_id', $member->id)->sum('amount');
            if ($member->points_balance !== $ledgerSum) {
                throw new RuntimeException(
                    "Saldo poin {$member->phone} ({$member->points_balance}) != buku besar ({$ledgerSum}).",
                );
            }
            $txCount = Transaction::query()->where('member_id', $member->id)->count();
            if ($member->total_transactions !== $txCount) {
                throw new RuntimeException("Hitungan transaksi member {$member->phone} tidak cocok.");
            }
            $expectedLevel = Level::fromTransactions($member->total_transactions);
            if ($member->level !== $expectedLevel) {
                throw new RuntimeException("Level member {$member->phone} tidak sesuai total transaksi.");
            }
        }
    }

    private function verifyStockNonNegativeAndLowStockPresent(): void
    {
        if (Product::query()->where('stock', '<', 0)->exists()) {
            throw new RuntimeException('Terdapat stok produk bernilai negatif.');
        }
        if (ProductVariant::query()->where('stock', '<', 0)->exists()) {
            throw new RuntimeException('Terdapat stok varian bernilai negatif.');
        }

        $zeroExists = Product::query()->whereDoesntHave('variants')->where('stock', 0)->exists()
            || ProductVariant::query()->where('stock', 0)->exists();
        $lowExists = Product::query()->whereDoesntHave('variants')->whereBetween('stock', [1, 5])->exists()
            || ProductVariant::query()->whereBetween('stock', [1, 5])->exists();

        if (! $zeroExists || ! $lowExists) {
            throw new RuntimeException('Target daftar Stok Menipis (<= 5 dan habis 0) belum terpenuhi.');
        }
    }

    private function verifyRedemptions(): void
    {
        $processed = Redemption::query()->where('status', RedemptionStatus::Terpakai)->get();
        foreach ($processed as $row) {
            $ledger = PointHistory::query()->where('redemption_id', $row->id)->first();
            if ($row->user_id === null || $row->processed_at === null || $ledger === null) {
                throw new RuntimeException("Penukaran terpakai {$row->code} tidak memiliki jejak lengkap.");
            }
            if ($ledger->amount !== -$row->points_spent) {
                throw new RuntimeException("Catatan poin penukaran {$row->code} tidak cocok.");
            }
        }

        $unprocessedIds = Redemption::query()
            ->whereIn('status', [RedemptionStatus::Menunggu, RedemptionStatus::Dibatalkan])
            ->pluck('id');

        if (PointHistory::query()->whereIn('redemption_id', $unprocessedIds)->exists()) {
            throw new RuntimeException('Voucher menunggu/dibatalkan tidak boleh memiliki catatan poin.');
        }
    }
}

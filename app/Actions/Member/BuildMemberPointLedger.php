<?php

declare(strict_types=1);

namespace App\Actions\Member;

use App\Models\Member;
use App\Models\PointHistory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

// Memisahkan perhitungan saldo berjalan buku besar poin lintas halaman dari Livewire dan Blade (Bagian 6).
class BuildMemberPointLedger
{
    /**
     * @return array{
     *     paginator: LengthAwarePaginator<int, PointHistory>,
     *     runningBalances: array<int, int>
     * }
     */
    public function execute(Member $member, int $perPage = 15): array
    {
        $paginator = $member->pointHistories()
            ->select(['id', 'member_id', 'transaction_id', 'redemption_id', 'amount', 'description', 'created_at'])
            ->with(['transaction:id,code', 'redemption:id,code'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        if ($paginator->isEmpty()) {
            return ['paginator' => $paginator, 'runningBalances' => []];
        }

        $offset = ($paginator->currentPage() - 1) * $paginator->perPage();
        $cursor = $this->calculateStartingBalance($member, $offset);
        $runningBalances = [];

        foreach ($paginator as $entry) {
            $runningBalances[$entry->id] = $cursor;
            $cursor -= $entry->amount;
        }

        return ['paginator' => $paginator, 'runningBalances' => $runningBalances];
    }

    private function calculateStartingBalance(Member $member, int $offset): int
    {
        $ledgerTotal = (int) $member->pointHistories()->sum('amount');

        if ($offset <= 0) {
            return $ledgerTotal;
        }

        // Kurangi mutasi pada halaman lebih baru agar saldo berjalan di halaman lama tetap eksak.
        $newerEntries = $member->pointHistories()
            ->select('amount')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($offset);

        $newerSum = (int) DB::query()->fromSub($newerEntries, 'newer_entries')->sum('amount');

        return $ledgerTotal - $newerSum;
    }
}

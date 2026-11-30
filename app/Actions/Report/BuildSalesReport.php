<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Enums\PaymentMethod;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

// Menyatukan kueri laporan penjualan antara tabel layar dan ekspor Excel agar hasil filter identik.
class BuildSalesReport
{
    /**
     * @return array{
     *     summary: array{
     *         totalRevenue: int,
     *         transactionCount: int,
     *         totalItemsSold: int,
     *         tunaiCount: int,
     *         tunaiRevenue: int,
     *         qrisCount: int,
     *         qrisRevenue: int
     *     },
     *     query: Builder<Transaction>
     * }
     */
    public function execute(CarbonImmutable $start, CarbonImmutable $end): array
    {
        return [
            'summary' => $this->summarize($start, $end),
            'query' => $this->baseQuery($start, $end),
        ];
    }

    /**
     * @return Builder<Transaction>
     */
    public function baseQuery(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return Transaction::query()
            ->with([
                'cashier:id,name',
                'member:id,name,member_code',
                'items:id,transaction_id,product_name,variant_name,qty',
            ])
            ->select(['id', 'code', 'user_id', 'member_id', 'total', 'payment_method', 'created_at'])
            ->whereBetween('created_at', [$start, $end])
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * @return array{
     *     totalRevenue: int,
     *     transactionCount: int,
     *     totalItemsSold: int,
     *     tunaiCount: int,
     *     tunaiRevenue: int,
     *     qrisCount: int,
     *     qrisRevenue: int
     * }
     */
    private function summarize(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $tunai = PaymentMethod::Tunai->value;
        $qris = PaymentMethod::Qris->value;

        $row = Transaction::query()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('COUNT(*) as tx_count, COALESCE(SUM(total), 0) as total_revenue')
            ->selectRaw('COALESCE(SUM(CASE WHEN payment_method = ? THEN 1 ELSE 0 END), 0) as tunai_count', [$tunai])
            ->selectRaw('COALESCE(SUM(CASE WHEN payment_method = ? THEN total ELSE 0 END), 0) as tunai_rev', [$tunai])
            ->selectRaw('COALESCE(SUM(CASE WHEN payment_method = ? THEN 1 ELSE 0 END), 0) as qris_count', [$qris])
            ->selectRaw('COALESCE(SUM(CASE WHEN payment_method = ? THEN total ELSE 0 END), 0) as qris_rev', [$qris])
            ->first();

        $itemsSold = (int) TransactionItem::query()
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->whereBetween('transactions.created_at', [$start, $end])
            ->sum('transaction_items.qty');

        return [
            'totalRevenue' => (int) ($row?->getAttribute('total_revenue') ?? 0),
            'transactionCount' => (int) ($row?->getAttribute('tx_count') ?? 0),
            'totalItemsSold' => $itemsSold,
            'tunaiCount' => (int) ($row?->getAttribute('tunai_count') ?? 0),
            'tunaiRevenue' => (int) ($row?->getAttribute('tunai_rev') ?? 0),
            'qrisCount' => (int) ($row?->getAttribute('qris_count') ?? 0),
            'qrisRevenue' => (int) ($row?->getAttribute('qris_rev') ?? 0),
        ];
    }
}

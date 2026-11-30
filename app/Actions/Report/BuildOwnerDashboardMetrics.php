<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Enums\RedemptionStatus;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Redemption;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\CarbonImmutable;

// Memusatkan kueri agregasi dashboard pemilik agar komponen Livewire tetap tipis sesuai Bagian 6.
class BuildOwnerDashboardMetrics
{
    private const int LOW_STOCK_LIMIT = 5;

    /**
     * @return array<string, mixed>
     */
    public function execute(?CarbonImmutable $reference = null): array
    {
        $now = ($reference ?? CarbonImmutable::now(ResolveReportDateRange::TIMEZONE))
            ->timezone(ResolveReportDateRange::TIMEZONE);
        $todayRange = [$now->startOfDay(), $now->endOfDay()];
        $monthRange = [$now->startOfMonth(), $now->endOfMonth()];

        return [
            'todayDateLabel' => $now->translatedFormat('d F Y'),
            'monthLabel' => $now->translatedFormat('F Y'),
            'todayRevenue' => (int) Transaction::query()->whereBetween('created_at', $todayRange)->sum('total'),
            'monthRevenue' => (int) Transaction::query()->whereBetween('created_at', $monthRange)->sum('total'),
            'todayTransactions' => Transaction::query()->whereBetween('created_at', $todayRange)->count(),
            'monthRedemptions' => Redemption::query()
                ->where('status', RedemptionStatus::Terpakai)
                ->whereBetween('processed_at', $monthRange)
                ->count(),
            'dailyRevenue' => $this->buildSevenDaySeries($now),
            'lowStockItems' => $this->queryLowStockItems(),
            'topProducts' => $this->queryTopProducts($monthRange[0], $monthRange[1]),
        ];
    }

    /**
     * @return list<array{date: string, shortLabel: string, fullLabel: string, revenue: int}>
     */
    private function buildSevenDaySeries(CarbonImmutable $now): array
    {
        $start = $now->subDays(6)->startOfDay();
        $revenueByDate = Transaction::query()
            ->whereBetween('created_at', [$start, $now->endOfDay()])
            ->selectRaw('DATE(created_at) as sale_date, COALESCE(SUM(total), 0) as revenue')
            ->groupByRaw('DATE(created_at)')
            ->pluck('revenue', 'sale_date');

        $series = [];
        for ($offset = 6; $offset >= 0; $offset--) {
            $day = $now->subDays($offset);
            $dateKey = $day->toDateString();
            $series[] = [
                'date' => $dateKey,
                'shortLabel' => $day->translatedFormat('d M'),
                'fullLabel' => $day->translatedFormat('d F Y'),
                'revenue' => (int) ($revenueByDate[$dateKey] ?? 0),
            ];
        }

        return $series;
    }

    /**
     * @return list<array{product_id: int, product_name: string, variant_name: ?string, stock: int}>
     */
    private function queryLowStockItems(): array
    {
        // Produk bervarian menyimpan stok di varian; produk tanpa varian di kolom products.stock (RANCANGAN §5.6).
        $singleProducts = Product::query()
            ->select(['id', 'name', 'stock'])
            ->whereDoesntHave('variants')
            ->where('stock', '<=', self::LOW_STOCK_LIMIT)
            ->get()
            ->map(fn (Product $p): array => $this->formatLowStockRow($p->id, $p->name, null, $p->stock));

        $variants = ProductVariant::query()
            ->with('product:id,name')
            ->select(['id', 'product_id', 'name', 'stock'])
            ->where('stock', '<=', self::LOW_STOCK_LIMIT)
            ->get()
            ->map(fn (ProductVariant $v): array => $this->formatLowStockRow(
                $v->product_id,
                $v->product->name,
                $v->name,
                $v->stock,
            ));

        return $singleProducts->concat($variants)
            ->sortBy([['stock', 'asc'], ['product_name', 'asc'], ['variant_name', 'asc']])
            ->values()
            ->all();
    }

    /**
     * @return array{product_id: int, product_name: string, variant_name: ?string, stock: int}
     */
    private function formatLowStockRow(int $productId, string $name, ?string $variant, int $stock): array
    {
        return [
            'product_id' => $productId,
            'product_name' => $name,
            'variant_name' => $variant,
            'stock' => $stock,
        ];
    }

    /**
     * @return list<array{product_id: int, product_name: string, total_qty: int, total_revenue: int}>
     */
    private function queryTopProducts(CarbonImmutable $start, CarbonImmutable $end): array
    {
        return TransactionItem::query()
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->whereBetween('transactions.created_at', [$start, $end])
            ->select('transaction_items.product_id')
            ->selectRaw('MAX(transaction_items.product_name) as product_name')
            ->selectRaw('SUM(transaction_items.qty) as total_qty')
            ->selectRaw('SUM(transaction_items.subtotal) as total_revenue')
            ->groupBy('transaction_items.product_id')
            ->orderByDesc('total_qty')
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get()
            ->map(fn (TransactionItem $row): array => [
                'product_id' => (int) $row->product_id,
                'product_name' => (string) $row->product_name,
                'total_qty' => (int) $row->getAttribute('total_qty'),
                'total_revenue' => (int) $row->getAttribute('total_revenue'),
            ])
            ->all();
    }
}

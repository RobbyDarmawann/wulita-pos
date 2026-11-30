<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Enums\RedemptionStatus;
use App\Models\Redemption;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

// Menyatukan kueri laporan penukaran poin antara tabel layar dan ekspor Excel agar hasil filter identik.
class BuildRedemptionReport
{
    /**
     * @return array{
     *     summary: array{redemptionCount: int, totalPointsSpent: int},
     *     query: Builder<Redemption>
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
     * @return Builder<Redemption>
     */
    public function baseQuery(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return Redemption::query()
            ->with([
                'member:id,name,member_code',
                'product:id,name',
                'variant:id,name',
                'cashier:id,name',
            ])
            ->select([
                'id',
                'code',
                'member_id',
                'product_id',
                'variant_id',
                'points_spent',
                'user_id',
                'status',
                'processed_at',
            ])
            ->where('status', RedemptionStatus::Terpakai)
            ->whereBetween('processed_at', [$start, $end])
            ->orderByDesc('processed_at')
            ->orderByDesc('id');
    }

    /**
     * @return array{redemptionCount: int, totalPointsSpent: int}
     */
    private function summarize(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $row = Redemption::query()
            ->where('status', RedemptionStatus::Terpakai)
            ->whereBetween('processed_at', [$start, $end])
            ->selectRaw('COUNT(*) as redemption_count, COALESCE(SUM(points_spent), 0) as points_total')
            ->first();

        return [
            'redemptionCount' => (int) ($row?->getAttribute('redemption_count') ?? 0),
            'totalPointsSpent' => (int) ($row?->getAttribute('points_total') ?? 0),
        ];
    }
}

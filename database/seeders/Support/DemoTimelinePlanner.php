<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Enums\PaymentMethod;
use App\Enums\RedemptionStatus;
use App\Models\Member;
use App\Models\Product;
use App\Models\ProductVariant;
use Carbon\CarbonImmutable;

// Mengatur simulasi kronologis 21 hari pada zona Asia/Makassar untuk shift, penjualan, dan penukaran.
class DemoTimelinePlanner
{
    private const string TIMEZONE = 'Asia/Makassar';

    public function __construct(
        private readonly DemoShiftSchedule $shifts,
        private readonly DemoCartPicker $carts,
        private readonly DemoSaleRecorder $sales,
        private readonly DemoRedemptionRecorder $redemptions,
    ) {
    }

    /** @param array<string, mixed> $master */
    public function simulate(array $master, ?CarbonImmutable $reference = null): void
    {
        $now = ($reference ?? CarbonImmutable::now(self::TIMEZONE))->timezone(self::TIMEZONE);
        $buyers = $this->buildBuyerSchedule();
        $cursor = 0;

        for ($dayIndex = 0; $dayIndex <= 20; $dayIndex++) {
            $day = $now->subDays(20 - $dayIndex)->startOfDay();
            $isToday = $dayIndex === 20;
            $dailyCount = $isToday ? 8 : ($dayIndex % 5 === 0 ? 8 : 7);
            $dayBuyers = array_slice($buyers, $cursor, $dailyCount);
            $cursor += $dailyCount;
            $this->simulateSingleDay($day, $dayIndex, $isToday, $now, $dayBuyers, $master);
        }
    }

    /**
     * @param  list<?string>  $dayBuyers
     * @param  array<string, mixed>  $master
     */
    private function simulateSingleDay(
        CarbonImmutable $day,
        int $dayIndex,
        bool $isToday,
        CarbonImmutable $now,
        array $dayBuyers,
        array $master,
    ): void {
        [$s1, $s2, $startAt, $span] = $this->shifts->openForDay($day, $isToday, $now, $master['cashiers']);
        $count = count($dayBuyers);

        foreach ($dayBuyers as $idx => $mKey) {
            $moment = $startAt->addMinutes(max(1, (int) floor((($idx + 1) / ($count + 1)) * $span)));
            $useFirst = ($idx % 2 === 0) || $s2 === null;
            $cashier = $useFirst ? $master['cashiers']['kasir1'] : $master['cashiers']['kasir2'];
            $method = mt_rand(1, 100) <= 70 ? PaymentMethod::Tunai : PaymentMethod::Qris;
            $member = $mKey !== null ? $master['members'][$mKey] : null;
            $cart = $this->carts->nextCart($master['skus']);
            $this->sales->recordSale($cashier, $useFirst ? $s1 : $s2, $member, $cart, $method, $moment);
        }

        $this->runDayRedemptions($dayIndex, $startAt->addMinutes(max(2, $span - 3)), $master);
    }

    /** @return list<?string> */
    private function buildBuyerSchedule(): array
    {
        $pool = array_fill(0, 50, null);
        foreach (['m1' => 36, 'm2' => 23, 'm3' => 16, 'm4' => 11, 'm5' => 6, 'm6' => 2] as $k => $n) {
            $pool = array_merge($pool, array_fill(0, $n, $k));
        }
        for ($i = count($pool) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$pool[$i], $pool[$j]] = [$pool[$j], $pool[$i]];
        }

        return array_merge($pool, ['m1', null, 'm2', 'm3', null, 'm4', 'm1', null]);
    }

    /** @param array<string, mixed> $master */
    private function runDayRedemptions(int $dayIndex, CarbonImmutable $moment, array $master): void
    {
        $plan = [
            10 => [['m1', 'p8', 'kasir1']], 13 => [['m2', 'p8', 'kasir2']],
            15 => [['m1', 'v2a', 'kasir1'], ['m3', 'p8', 'kasir2']], 17 => [['m2', 'v1a', 'kasir1']],
            19 => [['m3', 'p5', 'kasir2'], ['m4', 'p8', 'kasir1']], 20 => [['m1', 'v3a', 'kasir1']],
        ];
        foreach ($plan[$dayIndex] ?? [] as [$mKey, $sKey, $cKey]) {
            $sku = $this->pickEligibleSku($master['members'][$mKey], $sKey, $master['skus']);
            $this->redemptions->recordProcessed($master['members'][$mKey], $sku, $master['cashiers'][$cKey], $moment);
        }
        $this->seedUnprocessedVouchers($dayIndex, $moment, $master);
    }

    /** @param array<string, mixed> $master */
    private function seedUnprocessedVouchers(int $dayIndex, CarbonImmutable $moment, array $master): void
    {
        if ($dayIndex === 16) {
            $member = $master['members']['m2'];
            $sku = $this->pickEligibleSku($member, 'v2b', $master['skus']);
            $this->redemptions->recordVoucherOnly($member, $sku, RedemptionStatus::Dibatalkan, $moment);
        }
        if ($dayIndex === 20) {
            foreach ([['m1', 'p5'], ['m2', 'v2b'], ['m5', 'p8']] as [$mKey, $sKey]) {
                $member = $master['members'][$mKey];
                $sku = $this->pickEligibleSku($member, $sKey, $master['skus']);
                $this->redemptions->recordVoucherOnly($member, $sku, RedemptionStatus::Menunggu, $moment);
            }
        }
    }

    /**
     * @param  array<string, array{product: Product, variant: ?ProductVariant}>  $skus
     * @return array{product: Product, variant: ?ProductVariant}
     */
    private function pickEligibleSku(Member $member, string $preferred, array $skus): array
    {
        foreach ([$preferred, 'v1a', 'p5', 'v2a', 'v2b', 'p8'] as $key) {
            $p = $skus[$key]['product'];
            $holder = $skus[$key]['variant'] ?? $p;
            $canRedeem = $p->is_redeemable
                && $member->level->meets($p->min_level)
                && $member->points_balance >= (int) $p->point_price
                && $holder->stock >= 2;
            if ($canRedeem) {
                return $skus[$key];
            }
        }

        return $skus['p8'];
    }
}

<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Models\Shift;
use App\Models\User;
use Carbon\CarbonImmutable;

// Membuat jadwal shift harian kasir pada zona Asia/Makassar dengan shift kasir1 hari ini tetap terbuka.
class DemoShiftSchedule
{
    /**
     * @param  array{kasir1: User, kasir2: User}  $cashiers
     * @return array{0: Shift, 1: ?Shift, 2: CarbonImmutable, 3: int}
     */
    public function openForDay(
        CarbonImmutable $day,
        bool $isToday,
        CarbonImmutable $now,
        array $cashiers,
    ): array {
        if (! $isToday) {
            $s1 = $this->insertShift($cashiers['kasir1'], $day->setTime(8, 30), $day->setTime(15, 0));
            $s2 = $this->insertShift($cashiers['kasir2'], $day->setTime(15, 0), $day->setTime(21, 0));

            return [$s1, $s2, $day->setTime(9, 0), 660];
        }

        // Shift kasir1 HARI INI dibiarkan terbuka agar developer dapat langsung bertransaksi di layar kasir.
        $openAt = $now->hour >= 9 ? $day->setTime(8, 0) : $day->addMinutes(1);
        $endRef = $now->greaterThan($openAt->addMinutes(20)) ? $now->subMinutes(2) : $openAt->addMinutes(20);
        $latest = $endRef->greaterThan($day->endOfDay()) ? $day->endOfDay()->subMinute() : $endRef;
        $span = max(10, (int) $openAt->diffInMinutes($latest));

        return [$this->insertShift($cashiers['kasir1'], $openAt, null), null, $openAt, $span];
    }

    private function insertShift(User $cashier, CarbonImmutable $openedAt, ?CarbonImmutable $closedAt): Shift
    {
        $shift = new Shift();
        $shift->forceFill([
            'user_id' => $cashier->id,
            'opened_at' => $openedAt,
            'closed_at' => $closedAt,
            'created_at' => $openedAt,
            'updated_at' => $closedAt ?? $openedAt,
        ])->save();

        return $shift;
    }
}

<?php

declare(strict_types=1);

namespace App\Enums;

enum Level: string
{
    case Bronze = 'bronze';
    case Silver = 'silver';
    case Gold = 'gold';

    public function label(): string
    {
        return match ($this) {
            self::Bronze => 'Bronze',
            self::Silver => 'Silver',
            self::Gold => 'Gold',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Bronze => 'bronze',
            self::Silver => 'silver',
            self::Gold => 'gold',
        };
    }

    public function nextLevel(): ?self
    {
        return match ($this) {
            self::Bronze => self::Silver,
            self::Silver => self::Gold,
            self::Gold => null,
        };
    }

    public function nextThreshold(): ?int
    {
        // Ambang sesuai RANCANGAN.md Bagian 5.2: Silver mulai 11 transaksi, Gold mulai 31 transaksi.
        return match ($this) {
            self::Bronze => 11,
            self::Silver => 31,
            self::Gold => null,
        };
    }

    public function progressText(int $totalTransactions): string
    {
        $next = $this->nextLevel();
        $threshold = $this->nextThreshold();

        if ($next === null || $threshold === null) {
            return "{$totalTransactions} transaksi — Level tertinggi";
        }

        $remaining = max(0, $threshold - $totalTransactions);

        return "{$totalTransactions} transaksi — kurang {$remaining} transaksi menuju {$next->label()}";
    }

    public function rank(): int
    {
        return match ($this) {
            self::Bronze => 1,
            self::Silver => 2,
            self::Gold => 3,
        };
    }

    public function calculateEarnedPoints(int $totalPaid): int
    {
        $baseUnits = intdiv(max(0, $totalPaid), 1000);

        // Pengali sesuai RANCANGAN.md §5.1–5.2: Bronze ×1, Silver ×1,5 (floor), Gold ×2.
        return match ($this) {
            self::Bronze => $baseUnits,
            self::Silver => intdiv($baseUnits * 3, 2),
            self::Gold => $baseUnits * 2,
        };
    }

    public static function fromTransactions(int $totalTransactions): self
    {
        if ($totalTransactions >= 31) {
            return self::Gold;
        }

        return $totalTransactions >= 11 ? self::Silver : self::Bronze;
    }

    public function promoteTo(self $candidate): self
    {
        // Level member tidak pernah turun (RANCANGAN.md §4.3).
        return $candidate->rank() > $this->rank() ? $candidate : $this;
    }

    public function meets(self $minimum): bool
    {
        // Syarat level produk penukaran bersifat minimum; Gold memenuhi seluruh syarat (RANCANGAN.md §5.4).
        return $this->rank() >= $minimum->rank();
    }
}

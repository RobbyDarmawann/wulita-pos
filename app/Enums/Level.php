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
}

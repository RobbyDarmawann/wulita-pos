<?php

declare(strict_types=1);

namespace App\Enums;

enum RedemptionStatus: string
{
    case Menunggu = 'menunggu';
    case Terpakai = 'terpakai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Terpakai => 'Terpakai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Menunggu => 'warning',
            self::Terpakai => 'success',
            self::Dibatalkan => 'info',
        };
    }
}

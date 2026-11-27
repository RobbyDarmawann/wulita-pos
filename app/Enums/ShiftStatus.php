<?php

declare(strict_types=1);

namespace App\Enums;

enum ShiftStatus: string
{
    case Terbuka = 'terbuka';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Terbuka => 'Sedang Dibuka',
            self::Selesai => 'Selesai',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Terbuka => 'success',
            self::Selesai => 'info',
        };
    }
}

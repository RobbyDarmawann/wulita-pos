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
}

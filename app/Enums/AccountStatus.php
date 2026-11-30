<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountStatus: string
{
    case Aktif = 'aktif';
    case Nonaktif = 'nonaktif';

    public static function fromBool(bool $isActive): self
    {
        return $isActive ? self::Aktif : self::Nonaktif;
    }

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Nonaktif => 'Nonaktif',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Aktif => 'success',
            self::Nonaktif => 'danger',
        };
    }
}

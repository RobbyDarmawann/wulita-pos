<?php

declare(strict_types=1);

namespace App\Enums;

enum TransactionStatus: string
{
    case Lunas = 'lunas';

    public function label(): string
    {
        return match ($this) {
            self::Lunas => 'Lunas',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Lunas => 'success',
        };
    }
}

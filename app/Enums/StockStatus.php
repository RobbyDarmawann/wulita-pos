<?php

declare(strict_types=1);

namespace App\Enums;

enum StockStatus: string
{
    case Tersedia = 'tersedia';
    case Menipis = 'menipis';
    case Habis = 'habis';

    public function label(): string
    {
        return match ($this) {
            self::Tersedia => 'Tersedia',
            self::Menipis => 'Menipis',
            self::Habis => 'Habis',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Tersedia => 'success',
            self::Menipis => 'warning',
            self::Habis => 'danger',
        };
    }

    public static function fromStock(int $stock): self
    {
        if ($stock <= 0) {
            return self::Habis;
        }

        return $stock <= 5 ? self::Menipis : self::Tersedia;
    }

    public static function forCatalog(int $stock): self
    {
        return $stock > 0 ? self::Tersedia : self::Habis;
    }
}

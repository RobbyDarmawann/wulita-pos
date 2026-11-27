<?php

namespace App\Enums;

enum Role: string
{
    case Pemilik = 'pemilik';
    case Kasir = 'kasir';

    public function label(): string
    {
        return match ($this) {
            self::Pemilik => 'Pemilik',
            self::Kasir => 'Kasir',
        };
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::Pemilik => 'pemilik.dashboard',
            self::Kasir => 'kasir.shift',
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Report;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

// Menyatukan konversi rentang tanggal ke batas hari Asia/Makassar bagi 2 halaman & 2 ekspor laporan.
class ResolveReportDateRange
{
    public const string TIMEZONE = 'Asia/Makassar';

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function execute(string $startDate, string $endDate): array
    {
        $start = CarbonImmutable::createFromFormat('!Y-m-d', $startDate, self::TIMEZONE);
        $end = CarbonImmutable::createFromFormat('!Y-m-d', $endDate, self::TIMEZONE);

        if (! $start || ! $end || $start->format('Y-m-d') !== $startDate || $end->format('Y-m-d') !== $endDate) {
            throw new InvalidArgumentException('Format rentang tanggal laporan tidak sah.');
        }

        if ($end->lessThan($start)) {
            throw new InvalidArgumentException('Tanggal akhir tidak boleh lebih awal dari tanggal mulai.');
        }

        return [$start->startOfDay(), $end->endOfDay()];
    }
}

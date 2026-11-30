<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Member;
use Database\Seeders\Support\DemoConsistencyVerifier;
use Database\Seeders\Support\DemoMasterBuilder;
use Database\Seeders\Support\DemoTimelinePlanner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

// Mengisi data operasional demo 21 hari secara deterministik & atomik khusus lingkungan lokal (K7, K8).
class DemoOperationalSeeder extends Seeder
{
    public const string SENTINEL_PHONE = '081299990001';

    /** @var list<string> */
    public const array DEMO_PHONES = [
        '081299990001',
        '081299990002',
        '081299990003',
        '081299990004',
        '081299990005',
        '081299990006',
    ];

    public function run(): void
    {
        // Kata sandi demo pada seeder ini khusus lokal; tolak eksekusi di luar APP_ENV=local (K7).
        if (! app()->isLocal()) {
            throw new RuntimeException(
                'DemoOperationalSeeder hanya boleh dijalankan di lingkungan lokal (APP_ENV=local).',
            );
        }

        if (Member::query()->where('phone', self::SENTINEL_PHONE)->exists()) {
            $this->command?->info(
                'Data operasional demo sudah terpasang (sentinel ' . self::SENTINEL_PHONE . ' ditemukan). '
                . 'Untuk mengulang dari nol: php artisan migrate:fresh --seed lalu jalankan seeder ini lagi.',
            );

            return;
        }

        mt_srand(20261130);

        $summary = DB::transaction(function (): array {
            $master = app(DemoMasterBuilder::class)->build();
            app(DemoTimelinePlanner::class)->simulate($master);

            return app(DemoConsistencyVerifier::class)->verifyAndSummarize(self::DEMO_PHONES);
        });

        $this->printSummary($summary);
    }

    /**
     * @param  array<string, int|string>  $summary
     */
    private function printSummary(array $summary): void
    {
        if ($this->command === null) {
            return;
        }

        $this->command->info('DemoOperationalSeeder selesai dan lolos seluruh pemeriksaan konsistensi:');
        $this->command->line(sprintf(
            ' - Katalog   : %d produk (%d varian) | Member demo: %d akun',
            $summary['products'],
            $summary['variants'],
            $summary['members'],
        ));
        $this->command->line(sprintf(
            ' - Penjualan : %d transaksi (%s s/d %s WITA) | Total omzet: %d | Shift: %d',
            $summary['transactions'],
            $summary['period_start'],
            $summary['period_end'],
            $summary['total_revenue'],
            $summary['shifts'],
        ));
        $this->command->line(sprintf(
            ' - Penukaran : %d terpakai, %d menunggu, %d dibatalkan',
            $summary['redemptions_processed'],
            $summary['redemptions_waiting'],
            $summary['redemptions_cancelled'],
        ));
    }
}

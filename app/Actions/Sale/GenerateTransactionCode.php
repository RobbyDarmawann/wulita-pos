<?php

declare(strict_types=1);

namespace App\Actions\Sale;

use App\Models\Transaction;
use Carbon\CarbonInterface;
use DomainException;

// Membuat kode TRX-YYYYMMDD-XXXX urut harian; aman karena kunci rentang kode + indeks unik (K13).
class GenerateTransactionCode
{
    private const MAX_DAILY = 9999;

    /**
     * Wajib dipanggil di dalam DB::transaction, sesudah stok terkunci.
     */
    public function execute(CarbonInterface $moment): string
    {
        $prefix = 'TRX-' . $moment->format('Ymd') . '-';

        // Kunci kode terakhir hari ini agar dua kasir tidak mengambil nomor urut yang sama.
        $lastCode = Transaction::query()
            ->where('code', 'like', $prefix . '%')
            ->orderByDesc('code')
            ->lockForUpdate()
            ->value('code');

        $next = $lastCode === null ? 1 : ((int) substr($lastCode, -4)) + 1;

        if ($next > self::MAX_DAILY) {
            throw new DomainException('Nomor transaksi hari ini sudah mencapai batas 9999. Hubungi pemilik toko.');
        }

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}

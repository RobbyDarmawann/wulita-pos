<?php

declare(strict_types=1);

namespace App\Actions\Shift;

use App\Models\Shift;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

// Menutup shift terbuka milik kasir secara atomik dan menolak penutupan ulang pada klik ganda (K13).
class CloseShift
{
    public function execute(User $cashier): Shift
    {
        return DB::transaction(function () use ($cashier): Shift {
            // Kunci baris shift terbuka agar klik ganda tidak memproses penutupan dua kali.
            $shift = Shift::query()->openFor($cashier)->lockForUpdate()->first();

            if ($shift === null) {
                throw new DomainException('Tidak ada shift terbuka yang dapat ditutup saat ini.');
            }

            $shift->closed_at = now();
            $shift->save();

            return $shift;
        }, 3);
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Shift;

use App\Models\Shift;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

// Menegakkan aturan satu shift terbuka per kasir dengan penguncian baris kasir di database (K13).
class OpenShift
{
    public function execute(User $cashier): Shift
    {
        return DB::transaction(function () use ($cashier): Shift {
            // Kunci baris kasir agar dua klik ganda berbarengan tidak lolos pemeriksaan secara paralel.
            User::query()->whereKey($cashier->id)->lockForUpdate()->firstOrFail();

            if (Shift::query()->openFor($cashier)->lockForUpdate()->exists()) {
                throw new DomainException(
                    'Anda masih memiliki shift yang sedang terbuka. Tutup shift aktif terlebih dahulu.',
                );
            }

            $shift = new Shift();
            $shift->user_id = $cashier->id;
            $shift->opened_at = now();
            $shift->closed_at = null;
            $shift->save();

            return $shift;
        }, 3);
    }
}

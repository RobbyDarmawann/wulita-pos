<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Role;
use App\Models\Shift;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;

// Menyediakan satu pintu pengambilan shift aktif kasir untuk layar shift dan transaksi penjualan.
class ShiftService
{
    public function activeShiftFor(?Authenticatable $actor = null): ?Shift
    {
        $cashier = $actor ?? Auth::guard('web')->user();

        if (! $cashier instanceof User || ! $cashier->is_active || $cashier->role !== Role::Kasir) {
            return null;
        }

        return Shift::query()->openFor($cashier)->latest('opened_at')->first();
    }

    public function requireActiveShift(?Authenticatable $actor = null): Shift
    {
        $shift = $this->activeShiftFor($actor);

        if ($shift === null) {
            throw new DomainException(
                'Belum ada shift terbuka. Buka shift terlebih dahulu sebelum memproses transaksi.',
            );
        }

        return $shift;
    }

    /**
     * Wajib dipanggil di dalam DB::transaction; mengunci shift agar tidak ditutup di tengah penyimpanan.
     */
    public function lockActiveShift(User $cashier): Shift
    {
        $shift = Shift::query()->openFor($cashier)->lockForUpdate()->first();

        if ($shift === null) {
            throw new DomainException(
                'Belum ada shift terbuka. Buka shift terlebih dahulu sebelum memproses transaksi.',
            );
        }

        return $shift;
    }
}

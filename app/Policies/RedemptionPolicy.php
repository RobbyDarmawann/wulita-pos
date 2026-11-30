<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Member;
use App\Models\Redemption;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;

class RedemptionPolicy
{
    public function viewAnyForMember(?Authenticatable $actor): bool
    {
        return $this->isActiveMemberSession($actor);
    }

    public function createByMember(?Authenticatable $actor): bool
    {
        return $this->isActiveMemberSession($actor);
    }

    public function cancel(?Authenticatable $actor, Redemption $redemption): bool
    {
        // Hanya pemilik voucher yang boleh membatalkan vouchernya sendiri (K2).
        return $this->isActiveMemberSession($actor) && $redemption->member_id === $actor->id;
    }

    public function viewAny(?Authenticatable $actor): bool
    {
        return $this->isActiveCashier($actor);
    }

    public function create(?Authenticatable $actor): bool
    {
        return $this->isActiveCashier($actor);
    }

    public function process(?Authenticatable $actor): bool
    {
        return $this->isActiveCashier($actor);
    }

    private function isActiveMemberSession(?Authenticatable $actor): bool
    {
        return $actor instanceof Member && ! Auth::guard('web')->check();
    }

    private function isActiveCashier(?Authenticatable $actor): bool
    {
        return $actor instanceof User && $actor->is_active && $actor->role === Role::Kasir;
    }
}

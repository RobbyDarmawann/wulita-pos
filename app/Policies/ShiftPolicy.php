<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

class ShiftPolicy
{
    public function viewAny(?Authenticatable $actor): bool
    {
        return $this->isActiveCashier($actor);
    }

    public function create(?Authenticatable $actor): bool
    {
        return $this->isActiveCashier($actor);
    }

    public function close(?Authenticatable $actor, Shift $shift): bool
    {
        return $this->isActiveCashier($actor) && $shift->user_id === $actor->id;
    }

    private function isActiveCashier(?Authenticatable $actor): bool
    {
        return $actor instanceof User && $actor->is_active && $actor->role === Role::Kasir;
    }
}

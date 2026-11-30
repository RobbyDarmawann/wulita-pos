<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Member;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

class MemberPolicy
{
    public function viewAny(?Authenticatable $actor): bool
    {
        return $actor instanceof User && $actor->is_active && $actor->role === Role::Pemilik;
    }

    public function view(?Authenticatable $actor, Member $member): bool
    {
        return $actor instanceof User && $actor->is_active && $actor->role === Role::Pemilik;
    }

    public function create(?Authenticatable $actor): bool
    {
        return $actor instanceof User
            && $actor->is_active
            && in_array($actor->role, [Role::Pemilik, Role::Kasir], true);
    }
}

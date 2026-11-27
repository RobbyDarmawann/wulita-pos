<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->role === Role::Pemilik;
    }

    public function view(User $user, Category $category): bool
    {
        return $user->is_active && $user->role === Role::Pemilik;
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->role === Role::Pemilik;
    }

    public function update(User $user, Category $category): bool
    {
        return $user->is_active && $user->role === Role::Pemilik;
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->is_active && $user->role === Role::Pemilik;
    }
}

<?php

namespace App\Policies;

use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PortfolioPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function view(User $user, Portfolio $portfolio): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function update(User $user, Portfolio $portfolio): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function toggleStatus(User $user, Portfolio $portfolio): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function toggleActive(User $user, Portfolio $portfolio): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function delete(User $user, Portfolio $portfolio): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }
}

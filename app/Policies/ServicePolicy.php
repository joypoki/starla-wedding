<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ServicePolicy
{
    use HandlesAuthorization;

    /**
     * Super Admin, Admin, and Wedding Planner (read-only) can view services list.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin() || $user->isWeddingPlanner();
    }

    public function view(User $user, Service $service): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin() || $user->isWeddingPlanner();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function update(User $user, Service $service): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function delete(User $user, Service $service): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function toggleStatus(User $user, Service $service): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }
}

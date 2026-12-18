<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Auth\Access\HandlesAuthorization;

class VendorPolicy
{
    use HandlesAuthorization;

    /**
     * Super Admin & Admin manage all vendors; Wedding Planner views only vendors on their assigned events.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin() || $user->isWeddingPlanner();
    }

    public function view(User $user, Vendor $vendor): bool
    {
        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return true;
        }

        if ($user->isWeddingPlanner()) {
            return $vendor->isAssignedToPlanner($user);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function update(User $user, Vendor $vendor): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function toggleStatus(User $user, Vendor $vendor): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function delete(User $user, Vendor $vendor): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }
}

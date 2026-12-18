<?php

namespace App\Policies;

use App\Models\Package;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PackagePolicy
{
    use HandlesAuthorization;

    /**
     * Admin & Super Admin manage packages; Wedding Planner has read-only access.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin() || $user->isWeddingPlanner();
    }

    /**
     * Admin & Super Admin & Wedding Planner can view management detail;
     * Customer can only view active packages via catalog.
     */
    public function view(User $user, Package $package): bool
    {
        if ($user->isSuperAdmin() || $user->isAdmin() || $user->isWeddingPlanner()) {
            return true;
        }

        return $package->isActive();
    }

    /**
     * Any authenticated user may browse the active package catalog.
     */
    public function viewCatalog(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Viewing a package in the customer catalog requires the package to be active.
     */
    public function viewCatalogItem(User $user, Package $package): bool
    {
        return $user->is_active && $package->isActive();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function update(User $user, Package $package): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function delete(User $user, Package $package): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function toggleStatus(User $user, Package $package): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }
}

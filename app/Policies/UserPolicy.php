<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any users.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, User $model): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isAdmin()) {
            return ! $model->isSuperAdmin();
        }

        return $user->id === $model->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    /**
     * Determine whether the user can create a new account with the given role.
     */
    public function createWithRole(User $user, Role $newRole): bool
    {
        if (! $this->create($user)) {
            return false;
        }

        if ($newRole->slug === Role::SUPER_ADMIN && ! $user->isSuperAdmin()) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can update the target user's profile/account.
     * Role assignment is authorized separately via assignRole().
     */
    public function update(User $user, User $model): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isAdmin()) {
            return ! $model->isSuperAdmin();
        }

        return $user->id === $model->id;
    }

    /**
     * Determine whether the user can change the target user's role to the given role.
     */
    public function assignRole(User $user, User $target, Role $newRole): bool
    {
        // Only Super Admin and Admin may assign roles.
        if (! $user->isSuperAdmin() && ! $user->isAdmin()) {
            return false;
        }

        // Prevent changing one's own role (prevents self-escalation or accidental self-lockout).
        if ($user->id === $target->id && (int) $target->role_id !== (int) $newRole->id) {
            return false;
        }

        // Admin cannot modify a Super Admin's role or promote anyone to Super Admin.
        if (! $user->isSuperAdmin()) {
            if ($target->isSuperAdmin() || $newRole->slug === Role::SUPER_ADMIN) {
                return false;
            }
        }

        return true;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, User $model): bool
    {
        // Never allow deleting oneself.
        if ($user->id === $model->id) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            if ($model->isSuperAdmin()) {
                $activeSuperAdmins = User::whereHas('role', fn ($q) => $q->where('slug', Role::SUPER_ADMIN))
                    ->where('is_active', true)
                    ->count();

                return $activeSuperAdmins > 1;
            }

            return true;
        }

        if ($user->isAdmin()) {
            return ! $model->isSuperAdmin();
        }

        return false;
    }
}

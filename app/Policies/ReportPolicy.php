<?php

namespace App\Policies;

use App\Models\User;

class ReportPolicy
{
    public function viewCompanyReports(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function viewFinancialReports(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function viewEventReport(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin() || $user->isWeddingPlanner();
    }

    public function viewActivityReport(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin() || $user->isWeddingPlanner();
    }

    public function exportReport(User $user, string $type): bool
    {
        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return true;
        }

        if ($user->isWeddingPlanner()) {
            return in_array($type, ['events', 'activities'], true);
        }

        return false;
    }
}

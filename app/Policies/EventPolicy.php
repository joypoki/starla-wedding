<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\Rundown;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EventPolicy
{
    use HandlesAuthorization;

    /**
     * Super Admin, Admin, and Wedding Planner (strictly filtered in query) may view events list.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin() || $user->isWeddingPlanner();
    }

    public function viewOwnJourney(User $user): bool
    {
        return $user->isCustomer();
    }

    public function view(User $user, Event $event): bool
    {
        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return true;
        }

        if ($user->isWeddingPlanner()) {
            return $event->hasAssignedStaff($user);
        }

        if ($user->isCustomer()) {
            return $event->booking?->customer?->user_id === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function update(User $user, Event $event): bool
    {
        return ($user->isSuperAdmin() || $user->isAdmin())
            && $event->status !== Event::STATUS_CANCELLED;
    }

    public function updateStatus(User $user, Event $event): bool
    {
        return ($user->isSuperAdmin() || $user->isAdmin())
            && ! empty($event->allowedTransitions());
    }

    public function manageTeam(User $user, Event $event): bool
    {
        return ($user->isSuperAdmin() || $user->isAdmin())
            && $event->status !== Event::STATUS_CANCELLED;
    }

    public function manageVendors(User $user, Event $event): bool
    {
        return ($user->isSuperAdmin() || $user->isAdmin())
            && $event->status !== Event::STATUS_CANCELLED;
    }

    /**
     * Super Admin, Admin, or assigned Wedding Planner can manage checklist, timeline, and rundown.
     */
    public function manageOperations(User $user, Event $event): bool
    {
        if ($event->status === Event::STATUS_CANCELLED) {
            return false;
        }

        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return true;
        }

        if ($user->isWeddingPlanner()) {
            return $event->hasAssignedStaff($user);
        }

        return false;
    }

    public function printRundown(User $user, Event $event, Rundown $rundown): bool
    {
        if ((int) $rundown->event_id !== (int) $event->id) {
            return false;
        }

        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return true;
        }

        if ($user->isWeddingPlanner()) {
            return $event->hasAssignedStaff($user);
        }

        if ($user->isCustomer()) {
            return $event->booking?->customer?->user_id === $user->id
                && $rundown->isPublished();
        }

        return false;
    }
}

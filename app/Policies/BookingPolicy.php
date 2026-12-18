<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class BookingPolicy
{
    use HandlesAuthorization;

    /**
     * Admin & Super Admin can view all bookings; Wedding Planner can view index
     * filtered strictly to bookings whose event is assigned to them.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin() || $user->isWeddingPlanner();
    }

    /**
     * Customer can view their own booking list.
     */
    public function viewOwnAny(User $user): bool
    {
        return $user->isCustomer();
    }

    /**
     * Determine whether the user can view a specific booking.
     */
    public function view(User $user, Booking $booking): bool
    {
        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return true;
        }

        if ($user->isWeddingPlanner()) {
            return $booking->event()
                ->whereHas('staff', fn ($q) => $q->where('users.id', $user->id))
                ->exists();
        }

        if ($user->isCustomer()) {
            return $booking->customer?->user_id === $user->id;
        }

        return false;
    }

    /**
     * Only active customers may submit new bookings for themselves.
     */
    public function create(User $user): bool
    {
        return $user->isCustomer() && $user->is_active;
    }

    /**
     * Admin & Super Admin may process booking status transitions when not final.
     */
    public function updateStatus(User $user, Booking $booking): bool
    {
        if (! $user->isSuperAdmin() && ! $user->isAdmin()) {
            return false;
        }

        return ! empty($booking->allowedAdminTransitions());
    }

    /**
     * Customer may cancel only their own pending booking; Admin/Super Admin may cancel allowed transitions.
     */
    public function cancel(User $user, Booking $booking): bool
    {
        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return $booking->canTransitionTo(Booking::STATUS_CANCELLED);
        }

        if ($user->isCustomer()) {
            return $booking->customer?->user_id === $user->id
                && $booking->canBeCancelledByCustomer();
        }

        return false;
    }
}

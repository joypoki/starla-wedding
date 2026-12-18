<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class InvoicePolicy
{
    use HandlesAuthorization;

    /**
     * Only Super Admin and Admin can view all invoices. Wedding Planner is denied financial access.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function viewOwnAny(User $user): bool
    {
        return $user->isCustomer();
    }

    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return true;
        }

        if ($user->isCustomer()) {
            return $invoice->booking?->customer?->user_id === $user->id;
        }

        return false;
    }

    public function print(User $user, Invoice $invoice): bool
    {
        return $this->view($user, $invoice);
    }

    public function generateForBooking(User $user, Booking $booking): bool
    {
        return ($user->isSuperAdmin() || $user->isAdmin())
            && $booking->status === Booking::STATUS_CONFIRMED;
    }

    public function cancel(User $user, Invoice $invoice): bool
    {
        if (! $user->isSuperAdmin() && ! $user->isAdmin()) {
            return false;
        }

        return $invoice->status !== Invoice::STATUS_CANCELLED
            && $invoice->status !== Invoice::STATUS_PAID;
    }

    /**
     * Only the owning active customer may submit a manual payment for their payable invoice.
     */
    public function submitPayment(User $user, Invoice $invoice): bool
    {
        if (! $user->isCustomer() || ! $user->is_active) {
            return false;
        }

        if ($invoice->booking?->customer?->user_id !== $user->id) {
            return false;
        }

        return $invoice->status !== Invoice::STATUS_CANCELLED
            && $invoice->status !== Invoice::STATUS_PAID;
    }
}

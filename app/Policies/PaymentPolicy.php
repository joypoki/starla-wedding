<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PaymentPolicy
{
    use HandlesAuthorization;

    /**
     * Only Super Admin and Admin can view payment verification queue and transaction reports.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function viewOwnAny(User $user): bool
    {
        return $user->isCustomer();
    }

    public function view(User $user, Payment $payment): bool
    {
        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return true;
        }

        if ($user->isCustomer()) {
            return $payment->invoice?->booking?->customer?->user_id === $user->id;
        }

        return false;
    }

    public function viewProof(User $user, Payment $payment): bool
    {
        return $this->view($user, $payment);
    }

    /**
     * Only the owning active customer may submit manual payment for their invoice.
     */
    public function submitForInvoice(User $user, Invoice $invoice): bool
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

    public function verify(User $user, Payment $payment): bool
    {
        return ($user->isSuperAdmin() || $user->isAdmin()) && $payment->isPending();
    }
}

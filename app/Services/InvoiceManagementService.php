<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\InvoiceIssuedNotification;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class InvoiceManagementService
{
    /**
     * Issue an invoice idempotently for a confirmed booking using historical booking snapshot.
     *
     * @throws DomainException
     */
    public function issueForConfirmedBooking(
        Booking $booking,
        User $actor,
        ?string $ipAddress = null,
        bool $notify = true
    ): Invoice {
        $maxRetries = 5;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                [$invoice, $wasCreated] = DB::transaction(function () use ($booking, $actor, $ipAddress): array {
                    $lockedBooking = Booking::with(['customer.user'])
                        ->whereKey($booking->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($lockedBooking->status !== Booking::STATUS_CONFIRMED) {
                        throw new DomainException('Invoice hanya dapat diterbitkan untuk booking yang sudah disetujui.');
                    }

                    $existing = Invoice::where('booking_id', $lockedBooking->id)
                        ->lockForUpdate()
                        ->first();

                    if ($existing !== null) {
                        return [$existing, false];
                    }

                    $dueDays = max(1, (int) config('payment.invoice_due_days', 14));
                    $defaultDue = now()->addDays($dueDays)->startOfDay();
                    $eventDate  = $lockedBooking->event_date?->copy()->startOfDay();

                    $dueDate = ($eventDate && $eventDate->gte(now()->startOfDay()) && $eventDate->lt($defaultDue))
                        ? $eventDate
                        : $defaultDue;

                    $totalAmount = $lockedBooking->total_amount;

                    $invoice = Invoice::create([
                        'booking_id'     => $lockedBooking->id,
                        'invoice_number' => Invoice::generateInvoiceNumber(),
                        'total_amount'   => $totalAmount,
                        'due_date'       => $dueDate->format('Y-m-d'),
                        'issued_at'      => now(),
                        'status'         => Invoice::STATUS_UNPAID,
                    ]);

                    AuditLog::create([
                        'user_id'     => $actor->id,
                        'action'      => 'issue_invoice',
                        'module'      => 'invoices',
                        'description' => "Issued invoice {$invoice->invoice_number} for booking {$lockedBooking->booking_code}.",
                        'ip_address'  => $ipAddress,
                    ]);

                    return [$invoice->load('booking.customer.user'), true];
                });

                if ($wasCreated && $notify && $invoice->booking?->customer?->user) {
                    $invoice->booking->customer->user->notify(new InvoiceIssuedNotification($invoice));
                }

                return $invoice;
            } catch (QueryException $e) {
                $msg = strtolower($e->getMessage());
                if ($attempt < $maxRetries && str_contains($msg, 'invoice_number')) {
                    continue;
                }

                // If concurrent call already inserted the unique booking_id invoice, return it idempotently.
                if (str_contains($msg, 'booking_id')) {
                    $existing = Invoice::where('booking_id', $booking->id)->first();
                    if ($existing) {
                        return $existing;
                    }
                }

                throw $e;
            }
        }

        throw new DomainException('Gagal membuat nomor invoice unik. Silakan coba lagi.');
    }

    /**
     * Recalculate invoice status strictly from verified payments inside a DB transaction.
     */
    public function recalculateStatus(Invoice $invoice, ?User $actor = null, ?string $ipAddress = null): Invoice
    {
        if ($invoice->status === Invoice::STATUS_CANCELLED) {
            return $invoice;
        }

        $totalCents    = Invoice::toCents($invoice->total_amount);
        $verifiedCents = $invoice->payments()
            ->where('status', Payment::STATUS_VERIFIED)
            ->get(['amount'])
            ->sum(fn (Payment $p) => Invoice::toCents($p->amount));

        if ($verifiedCents >= $totalCents && $totalCents > 0) {
            $nextStatus = Invoice::STATUS_PAID;
        } elseif ($verifiedCents > 0) {
            $nextStatus = Invoice::STATUS_PARTIAL;
        } elseif ($invoice->due_date && $invoice->due_date->isPast()) {
            $nextStatus = Invoice::STATUS_OVERDUE;
        } else {
            $nextStatus = Invoice::STATUS_UNPAID;
        }

        if ($invoice->status !== $nextStatus) {
            $oldStatus = $invoice->status;
            $invoice->update(['status' => $nextStatus]);

            AuditLog::create([
                'user_id'     => $actor?->id,
                'action'      => 'update_invoice_status',
                'module'      => 'invoices',
                'description' => "Invoice {$invoice->invoice_number} status updated from '{$oldStatus}' to '{$nextStatus}'.",
                'ip_address'  => $ipAddress,
            ]);
        }

        return $invoice->fresh();
    }

    /**
     * Cancel an invoice safely only when no verified payments exist.
     *
     * @throws DomainException
     */
    public function cancelInvoice(Invoice $invoice, User $actor, string $reason, ?string $ipAddress = null): Invoice
    {
        $reason = trim($reason);

        if (blank($reason)) {
            throw new DomainException('Alasan pembatalan invoice wajib diisi.');
        }

        return DB::transaction(function () use ($invoice, $actor, $reason, $ipAddress): Invoice {
            $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === Invoice::STATUS_CANCELLED) {
                throw new DomainException('Invoice sudah dibatalkan.');
            }

            if ($locked->status === Invoice::STATUS_PAID || $locked->verifiedPaidCents() > 0) {
                throw new DomainException(
                    'Invoice tidak dapat dibatalkan karena sudah terdapat pembayaran terverifikasi (modul refund belum tersedia).'
                );
            }

            // Reject any still-pending payments cleanly without deleting transaction history.
            $locked->payments()
                ->where('status', Payment::STATUS_PENDING)
                ->update([
                    'status'           => Payment::STATUS_REJECTED,
                    'verified_by'      => $actor->id,
                    'verified_at'      => now(),
                    'rejection_reason' => "Invoice dibatalkan: {$reason}",
                ]);

            $locked->update([
                'status'              => Invoice::STATUS_CANCELLED,
                'cancelled_at'        => now(),
                'cancellation_reason' => $reason,
            ]);

            AuditLog::create([
                'user_id'     => $actor->id,
                'action'      => 'cancel_invoice',
                'module'      => 'invoices',
                'description' => "Cancelled invoice {$locked->invoice_number}.",
                'ip_address'  => $ipAddress,
            ]);

            return $locked->fresh('payments');
        });
    }
}

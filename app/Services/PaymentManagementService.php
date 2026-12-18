<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Notifications\PaymentStatusUpdatedNotification;
use App\Notifications\PaymentSubmittedNotification;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class PaymentManagementService
{
    public function __construct(
        protected InvoiceManagementService $invoiceService,
        protected ?SecureMediaService $mediaService = null
    ) {
        $this->mediaService ??= app(SecureMediaService::class);
    }

    /**
     * Submit a manual payment for an invoice with server-side anti-overpayment locking and proof hardening.
     *
     * @throws DomainException
     */
    public function submitPayment(
        Invoice $invoice,
        User $actor,
        array $validated,
        UploadedFile $proofFile,
        ?string $ipAddress = null
    ): Payment {
        $storedPath = $this->storeProofSafely($proofFile);

        try {
            $maxRetries = 5;

            for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
                try {
                    $payment = DB::transaction(function () use ($invoice, $actor, $validated, $storedPath, $ipAddress): Payment {
                        $lockedInvoice = Invoice::with('booking.customer.user')
                            ->whereKey($invoice->id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        if ($lockedInvoice->status === Invoice::STATUS_CANCELLED) {
                            throw new DomainException('Invoice yang dibatalkan tidak dapat dibayar.');
                        }

                        if ($lockedInvoice->status === Invoice::STATUS_PAID) {
                            throw new DomainException('Invoice ini sudah lunas.');
                        }

                        if ($lockedInvoice->booking?->customer?->user_id !== $actor->id) {
                            throw new DomainException('Anda tidak berhak mengajukan pembayaran untuk invoice ini.');
                        }

                        $amountCents    = Invoice::toCents((string) $validated['amount']);
                        $availableCents = $lockedInvoice->availableToSubmitCents();

                        if ($amountCents <= 0) {
                            throw new DomainException('Nominal pembayaran harus lebih besar dari nol.');
                        }

                        if ($amountCents > $availableCents) {
                            throw new DomainException('Nominal pembayaran melebihi sisa tagihan yang tersedia.');
                        }

                        $payment = Payment::create([
                            'invoice_id'       => $lockedInvoice->id,
                            'submitted_by'     => $actor->id,
                            'payment_code'     => Payment::generatePaymentCode(),
                            'amount'           => Invoice::fromCents($amountCents),
                            'payment_method'   => $validated['payment_method'],
                            'reference_number' => $validated['reference_number'] ?? null,
                            'payment_date'     => $validated['payment_date'],
                            'proof_image'      => $storedPath,
                            'status'           => Payment::STATUS_PENDING,
                            'notes'            => $validated['notes'] ?? null,
                        ]);

                        AuditLog::create([
                            'user_id'     => $actor->id,
                            'action'      => 'submit_payment',
                            'module'      => 'payments',
                            'description' => "Submitted payment {$payment->payment_code} for invoice {$lockedInvoice->invoice_number} (amount: {$payment->amount}).",
                            'ip_address'  => $ipAddress,
                        ]);

                        return $payment->load(['invoice.booking.customer.user']);
                    });

                    $this->notifyAdminsOnPaymentSubmitted($payment);

                    return $payment;
                } catch (QueryException $e) {
                    if ($attempt < $maxRetries && str_contains(strtolower($e->getMessage()), 'payment_code')) {
                        continue;
                    }

                    throw $e;
                }
            }

            throw new DomainException('Gagal membuat kode pembayaran unik.');
        } catch (Throwable $e) {
            if ($storedPath && Storage::disk('local')->exists($storedPath)) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $e;
        }
    }

    /**
     * Verify or reject a pending payment atomically with row locks preventing overpayment.
     *
     * @throws DomainException
     */
    public function processVerification(
        Payment $payment,
        User $actor,
        string $decision,
        ?string $rejectionReason = null,
        ?string $ipAddress = null
    ): Payment {
        $rejectionReason = $rejectionReason !== null ? trim($rejectionReason) : null;

        $processed = DB::transaction(function () use ($payment, $actor, $decision, $rejectionReason, $ipAddress): Payment {
            $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if (! $lockedPayment->isPending()) {
                throw new DomainException('Pembayaran ini sudah diverifikasi atau ditolak sebelumnya.');
            }

            $lockedInvoice = Invoice::with('booking.customer.user')
                ->whereKey($lockedPayment->invoice_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedInvoice->status === Invoice::STATUS_CANCELLED) {
                throw new DomainException('Pembayaran tidak dapat diproses karena invoice sudah dibatalkan.');
            }

            if ($decision === 'verify') {
                $totalCents    = Invoice::toCents($lockedInvoice->total_amount);
                $verifiedCents = $lockedInvoice->payments()
                    ->where('status', Payment::STATUS_VERIFIED)
                    ->get(['amount'])
                    ->sum(fn (Payment $p) => Invoice::toCents($p->amount));
                $paymentCents  = Invoice::toCents($lockedPayment->amount);

                if (($verifiedCents + $paymentCents) > $totalCents) {
                    throw new DomainException('Verifikasi ditolak karena total pembayaran akan melebihi nilai tagihan invoice.');
                }

                $lockedPayment->update([
                    'status'      => Payment::STATUS_VERIFIED,
                    'verified_by' => $actor->id,
                    'verified_at' => now(),
                ]);

                $this->invoiceService->recalculateStatus($lockedInvoice, $actor, $ipAddress);

                AuditLog::create([
                    'user_id'     => $actor->id,
                    'action'      => 'verify_payment',
                    'module'      => 'payments',
                    'description' => "Verified payment {$lockedPayment->payment_code} for invoice {$lockedInvoice->invoice_number}.",
                    'ip_address'  => $ipAddress,
                ]);
            } elseif ($decision === 'reject') {
                if (blank($rejectionReason)) {
                    throw new DomainException('Alasan penolakan pembayaran wajib diisi.');
                }

                $lockedPayment->update([
                    'status'           => Payment::STATUS_REJECTED,
                    'verified_by'      => $actor->id,
                    'verified_at'      => now(),
                    'rejection_reason' => $rejectionReason,
                ]);

                AuditLog::create([
                    'user_id'     => $actor->id,
                    'action'      => 'reject_payment',
                    'module'      => 'payments',
                    'description' => "Rejected payment {$lockedPayment->payment_code} for invoice {$lockedInvoice->invoice_number}.",
                    'ip_address'  => $ipAddress,
                ]);
            } else {
                throw new DomainException('Keputusan verifikasi tidak dikenali.');
            }

            return $lockedPayment->fresh(['invoice.booking.customer.user', 'verifier']);
        });

        $customerUser = $processed->invoice?->booking?->customer?->user;
        if ($customerUser) {
            $customerUser->notify(new PaymentStatusUpdatedNotification($processed, $processed->invoice));
        }

        return $processed;
    }

    /**
     * Store payment proof safely on private 'local' disk via SecureMediaService (mandatory GD re-encoding for images).
     */
    protected function storeProofSafely(UploadedFile $file): string
    {
        return $this->mediaService->storePrivateProof($file, 'payment-proofs');
    }

    protected function notifyAdminsOnPaymentSubmitted(Payment $payment): void
    {
        $admins = User::whereHas('role', fn ($q) => $q->whereIn('slug', [Role::SUPER_ADMIN, Role::ADMIN]))
            ->where('is_active', true)
            ->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new PaymentSubmittedNotification($payment));
        }
    }
}

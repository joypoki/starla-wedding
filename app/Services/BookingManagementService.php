<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\BookingStatusHistory;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BookingStatusUpdatedNotification;
use App\Notifications\BookingSubmittedNotification;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class BookingManagementService
{
    public function __construct(
        protected InvoiceManagementService $invoiceService,
        protected EventManagementService $eventService
    ) {}

    /**
     * Create a new booking with server-side price/package/service snapshots and concurrency-safe code generation.
     *
     * @throws DomainException
     */
    public function createBooking(User $actor, int $packageId, array $validated, ?string $ipAddress = null): Booking
    {
        $maxRetries = 5;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $booking = DB::transaction(function () use ($actor, $packageId, $validated, $ipAddress): Booking {
                    // Lock the package row where supported and re-verify active status inside transaction.
                    $package = Package::with(['activeServices' => fn ($q) => $q->orderBy('services.id')])
                        ->whereKey($packageId)
                        ->lockForUpdate()
                        ->first();

                    if (! $package || ! $package->isActive()) {
                        throw new DomainException('Paket wedding tidak ditemukan atau tidak aktif.');
                    }

                    $guestCount = (int) $validated['guest_count'];
                    if ($package->guest_capacity !== null && $guestCount > $package->guest_capacity) {
                        throw new DomainException("Jumlah tamu melebihi kapasitas maksimal paket ({$package->guest_capacity} orang).");
                    }

                    // Ensure customer profile exists for this authenticated user (never trust client user_id/customer_id).
                    $customer = Customer::firstOrCreate(['user_id' => $actor->id]);

                    if (! empty($validated['phone']) && $actor->phone !== $validated['phone']) {
                        $actor->update(['phone' => $validated['phone']]);
                    }

                    // Prevent accidental duplicate active submission by the same customer for the same package & date.
                    $duplicateActive = Booking::where('customer_id', $customer->id)
                        ->where('package_id', $package->id)
                        ->whereDate('event_date', $validated['event_date'])
                        ->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED])
                        ->exists();

                    if ($duplicateActive) {
                        throw new DomainException('Anda sudah memiliki pengajuan booking aktif untuk paket dan tanggal acara tersebut.');
                    }

                    $booking = Booking::create([
                        'booking_code'           => Booking::generateBookingCode(),
                        'customer_id'            => $customer->id,
                        'package_id'             => $package->id,
                        'partner_name'           => $validated['partner_name'] ?? null,
                        'event_date'             => $validated['event_date'],
                        'event_time'             => $validated['event_time'] ?? null,
                        'event_location'         => $validated['event_location'],
                        'guest_count'            => $guestCount,
                        'package_name_snapshot'  => $package->name,
                        'package_price_snapshot' => $package->price,
                        'total_amount'           => $package->price,
                        'notes'                  => $validated['notes'] ?? null,
                        'status'                 => Booking::STATUS_PENDING,
                    ]);

                    // Snapshot active package services into booking_items.
                    foreach ($package->activeServices as $service) {
                        $qty       = max(1, (int) ($service->pivot->quantity ?? 1));
                        $unitPrice = (string) $service->price;
                        $subtotal  = $this->multiplyDecimal($unitPrice, $qty);

                        BookingItem::create([
                            'booking_id' => $booking->id,
                            'service_id' => $service->id,
                            'item_name'  => $service->name,
                            'quantity'   => $qty,
                            'unit_price' => $unitPrice,
                            'subtotal'   => $subtotal,
                        ]);
                    }

                    BookingStatusHistory::create([
                        'booking_id'  => $booking->id,
                        'changed_by'  => $actor->id,
                        'from_status' => null,
                        'to_status'   => Booking::STATUS_PENDING,
                        'notes'       => 'Pengajuan booking dibuat oleh customer.',
                    ]);

                    AuditLog::create([
                        'user_id'     => $actor->id,
                        'action'      => 'create_booking',
                        'module'      => 'bookings',
                        'description' => "Created booking {$booking->booking_code} for package '{$package->name}'.",
                        'ip_address'  => $ipAddress,
                    ]);

                    return $booking->load(['package', 'bookingItems', 'customer.user', 'statusHistories.actor']);
                });

                $this->notifyOnBookingCreated($booking, $actor);

                return $booking;
            } catch (QueryException $e) {
                // Retry only when booking_code unique constraint collides under high concurrency.
                $isUniqueCollision = str_contains(strtolower($e->getMessage()), 'booking_code')
                    || in_array((string) $e->getCode(), ['23000', '23505'], true);

                if ($isUniqueCollision && $attempt < $maxRetries && str_contains(strtolower($e->getMessage()), 'booking_code')) {
                    continue;
                }

                throw $e;
            }
        }

        throw new DomainException('Gagal membuat kode booking unik. Silakan coba lagi.');
    }

    /**
     * Transition booking status by Admin or Super Admin with strict state machine validation.
     *
     * @throws DomainException
     */
    public function transitionStatus(
        Booking $booking,
        User $actor,
        string $targetStatus,
        ?string $reason = null,
        ?string $ipAddress = null
    ): Booking {
        $reason = $reason !== null ? trim($reason) : null;

        $updated = DB::transaction(function () use ($booking, $actor, $targetStatus, $reason, $ipAddress): Booking {
            $locked = Booking::with(['invoice', 'event'])->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! $locked->canTransitionTo($targetStatus)) {
                throw new DomainException("Perubahan status dari '{$locked->status}' ke '{$targetStatus}' tidak diizinkan.");
            }

            if ($targetStatus === Booking::STATUS_REJECTED && blank($reason)) {
                throw new DomainException('Alasan penolakan wajib diisi.');
            }

            if ($targetStatus === Booking::STATUS_CANCELLED && $locked->invoice !== null) {
                $this->invoiceService->cancelInvoice(
                    $locked->invoice,
                    $actor,
                    $reason ?: 'Booking dibatalkan oleh administrator.',
                    $ipAddress
                );
            }

            $fromStatus = $locked->status;
            $updateData = [
                'status'      => $targetStatus,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ];

            if ($targetStatus === Booking::STATUS_REJECTED) {
                $updateData['rejection_reason'] = $reason;
            } elseif ($targetStatus === Booking::STATUS_CANCELLED) {
                $updateData['cancellation_reason'] = $reason ?: 'Dibatalkan oleh administrator.';
            }

            $locked->update($updateData);

            if ($targetStatus === Booking::STATUS_CONFIRMED) {
                $this->invoiceService->issueForConfirmedBooking($locked, $actor, $ipAddress, notify: false);
                $this->eventService->createForConfirmedBooking($locked, $actor, $ipAddress, notify: false);
            } elseif ($targetStatus === Booking::STATUS_CANCELLED && $locked->event !== null) {
                $this->eventService->cancelFromBooking($locked->event, $actor, $reason, $ipAddress);
            }

            BookingStatusHistory::create([
                'booking_id'  => $locked->id,
                'changed_by'  => $actor->id,
                'from_status' => $fromStatus,
                'to_status'   => $targetStatus,
                'notes'       => $reason ?: $this->defaultTransitionNote($targetStatus),
            ]);

            $action = match ($targetStatus) {
                Booking::STATUS_CONFIRMED => 'approve_booking',
                Booking::STATUS_REJECTED  => 'reject_booking',
                Booking::STATUS_CANCELLED => 'cancel_booking',
                default                   => 'update_booking_status',
            };

            AuditLog::create([
                'user_id'     => $actor->id,
                'action'      => $action,
                'module'      => 'bookings',
                'description' => "Booking {$locked->booking_code} status changed from '{$fromStatus}' to '{$targetStatus}'.",
                'ip_address'  => $ipAddress,
            ]);

            return $locked->load(['customer.user', 'statusHistories.actor', 'bookingItems', 'reviewer', 'invoice']);
        });

        if ($updated->customer?->user) {
            $updated->customer->user->notify(new BookingStatusUpdatedNotification($updated, $reason));

            if ($targetStatus === Booking::STATUS_CONFIRMED && $updated->invoice) {
                $updated->customer->user->notify(new \App\Notifications\InvoiceIssuedNotification($updated->invoice));
            }
        }

        return $updated;
    }

    /**
     * Cancel a pending booking by the owning customer.
     *
     * @throws DomainException
     */
    public function cancelByCustomer(Booking $booking, User $actor, ?string $reason = null, ?string $ipAddress = null): Booking
    {
        $reason = $reason !== null ? trim($reason) : null;

        $updated = DB::transaction(function () use ($booking, $actor, $reason, $ipAddress): Booking {
            $locked = Booking::with('customer')->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->customer?->user_id !== $actor->id) {
                throw new DomainException('Anda tidak memiliki izin membatalkan booking ini.');
            }

            if (! $locked->canBeCancelledByCustomer()) {
                throw new DomainException('Booking yang sudah diproses tidak dapat dibatalkan oleh customer.');
            }

            $fromStatus = $locked->status;
            $note       = $reason ?: 'Dibatalkan oleh customer.';

            $locked->update([
                'status'              => Booking::STATUS_CANCELLED,
                'cancellation_reason' => $note,
            ]);

            BookingStatusHistory::create([
                'booking_id'  => $locked->id,
                'changed_by'  => $actor->id,
                'from_status' => $fromStatus,
                'to_status'   => Booking::STATUS_CANCELLED,
                'notes'       => $note,
            ]);

            AuditLog::create([
                'user_id'     => $actor->id,
                'action'      => 'customer_cancel_booking',
                'module'      => 'bookings',
                'description' => "Customer cancelled booking {$locked->booking_code}.",
                'ip_address'  => $ipAddress,
            ]);

            return $locked->load(['customer.user', 'statusHistories.actor', 'bookingItems']);
        });

        $actor->notify(new BookingStatusUpdatedNotification($updated, $reason));

        $admins = User::whereHas('role', fn ($q) => $q->whereIn('slug', [Role::SUPER_ADMIN, Role::ADMIN]))
            ->where('is_active', true)
            ->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new BookingStatusUpdatedNotification($updated, $reason ?: 'Dibatalkan oleh customer.'));
        }

        return $updated;
    }

    protected function notifyOnBookingCreated(Booking $booking, User $customerUser): void
    {
        $customerUser->notify(new BookingSubmittedNotification($booking, forAdmin: false));

        $admins = User::whereHas('role', fn ($q) => $q->whereIn('slug', [Role::SUPER_ADMIN, Role::ADMIN]))
            ->where('is_active', true)
            ->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new BookingSubmittedNotification($booking, forAdmin: true));
        }
    }

    protected function defaultTransitionNote(string $status): string
    {
        return match ($status) {
            Booking::STATUS_CONFIRMED => 'Booking diverifikasi dan disetujui oleh administrator.',
            Booking::STATUS_CANCELLED => 'Booking dibatalkan oleh administrator.',
            default                   => "Status diubah menjadi {$status}.",
        };
    }

    /**
     * Exact decimal multiplication avoiding IEEE-754 float precision drift.
     */
    protected function multiplyDecimal(string $decimal, int $quantity): string
    {
        if (function_exists('bcmul')) {
            return bcmul($decimal, (string) $quantity, 2);
        }

        $cents = (int) round(((float) $decimal) * 100) * $quantity;
        $sign  = $cents < 0 ? '-' : '';
        $cents = abs($cents);

        return sprintf('%s%d.%02d', $sign, intdiv($cents, 100), $cents % 100);
    }
}

<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Event;
use App\Models\EventActivityLog;
use App\Models\EventStaff;
use App\Models\EventVendor;
use App\Models\Role;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\EventActivityNotification;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class EventManagementService
{
    /**
     * Create an operational event idempotently from a confirmed booking.
     *
     * @throws DomainException
     */
    public function createForConfirmedBooking(
        Booking $booking,
        User $actor,
        ?string $ipAddress = null,
        bool $notify = true
    ): Event {
        [$event, $wasCreated] = DB::transaction(function () use ($booking, $actor, $ipAddress): array {
            $lockedBooking = Booking::with(['customer.user'])
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBooking->status !== Booking::STATUS_CONFIRMED) {
                throw new DomainException('Event hanya dapat dibuat dari booking yang sudah disetujui.');
            }

            $existing = Event::where('booking_id', $lockedBooking->id)->lockForUpdate()->first();
            if ($existing !== null) {
                return [$existing, false];
            }

            $customerName = $lockedBooking->partner_name
                ?: $lockedBooking->customer?->user?->name
                ?: $lockedBooking->booking_code;

            $event = Event::create([
                'booking_id' => $lockedBooking->id,
                'event_name' => "Wedding {$customerName}",
                'bride_name' => $lockedBooking->partner_name,
                'start_date' => $lockedBooking->event_date,
                'end_date'   => $lockedBooking->event_date,
                'venue'      => $lockedBooking->event_location,
                'progress'   => 0,
                'status'     => Event::STATUS_PLANNING,
            ]);

            $this->recordActivity(
                $event,
                $actor,
                'event_created',
                "Event '{$event->event_name}' dibuat dari booking {$lockedBooking->booking_code}.",
                customerVisible: true,
                ipAddress: $ipAddress
            );

            return [$event, true];
        });

        if ($wasCreated && $notify) {
            $this->notifyAdmins($event, 'Event Baru Dibuat', "Event {$event->event_name} telah dibuat.");
        }

        return $event;
    }

    public function updateDetails(Event $event, User $actor, array $data, ?string $ipAddress = null): Event
    {
        return DB::transaction(function () use ($event, $actor, $data, $ipAddress): Event {
            $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === Event::STATUS_CANCELLED) {
                throw new DomainException('Event yang dibatalkan tidak dapat diubah.');
            }

            // Never allow manual override of calculated progress or booking_id.
            unset($data['progress'], $data['booking_id'], $data['status']);

            $locked->update($data);

            $this->recordActivity(
                $locked,
                $actor,
                'event_updated',
                "Informasi event '{$locked->event_name}' diperbarui.",
                customerVisible: true,
                ipAddress: $ipAddress
            );

            return $locked->fresh();
        });
    }

    /**
     * Transition event status safely following allowed transitions.
     *
     * @throws DomainException
     */
    public function transitionStatus(Event $event, User $actor, string $targetStatus, ?string $ipAddress = null): Event
    {
        $updated = DB::transaction(function () use ($event, $actor, $targetStatus, $ipAddress): Event {
            $locked = Event::with(['booking.customer.user', 'staff'])->whereKey($event->id)->lockForUpdate()->firstOrFail();

            if (! $locked->canTransitionTo($targetStatus)) {
                throw new DomainException("Perubahan status event dari '{$locked->status}' ke '{$targetStatus}' tidak diizinkan.");
            }

            $oldStatus = $locked->status;
            $locked->update(['status' => $targetStatus]);

            $this->recordActivity(
                $locked,
                $actor,
                'event_status_changed',
                "Status event berubah dari '{$oldStatus}' menjadi '{$targetStatus}'.",
                customerVisible: true,
                ipAddress: $ipAddress
            );

            return $locked->fresh(['booking.customer.user', 'staff']);
        });

        if (in_array($targetStatus, [Event::STATUS_COMPLETED, Event::STATUS_CANCELLED], true)) {
            $label = $updated->statusLabel();
            $this->notifyStakeholders($updated, 'Pembaruan Status Event', "Status event {$updated->event_name} kini: {$label}.");
        }

        return $updated;
    }

    /**
     * Cancel event when underlying booking is cancelled without deleting checklists, rundowns, or history.
     */
    public function cancelFromBooking(Event $event, User $actor, ?string $reason = null, ?string $ipAddress = null): Event
    {
        $updated = DB::transaction(function () use ($event, $actor, $reason, $ipAddress): Event {
            $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === Event::STATUS_CANCELLED) {
                return $locked;
            }

            $locked->update(['status' => Event::STATUS_CANCELLED]);

            $note = $reason ? " Alasan: {$reason}" : '';
            $this->recordActivity(
                $locked,
                $actor,
                'event_cancelled',
                "Event dibatalkan mengikuti pembatalan booking.{$note}",
                customerVisible: true,
                ipAddress: $ipAddress
            );

            return $locked->fresh(['booking.customer.user', 'staff']);
        });

        $this->notifyStakeholders($updated, 'Event Dibatalkan', "Event {$updated->event_name} telah dibatalkan.");

        return $updated;
    }

    /**
     * Assign a validated staff member (Super Admin, Admin, Wedding Planner) to an event.
     *
     * @throws DomainException
     */
    public function assignStaff(
        Event $event,
        User $actor,
        int $staffUserId,
        string $assignment,
        string $status = 'assigned',
        ?string $ipAddress = null
    ): EventStaff {
        $staffUser = User::with('role')->findOrFail($staffUserId);

        if (! $staffUser->isStaff() || ! $staffUser->is_active) {
            throw new DomainException('Hanya akun staf aktif (Wedding Planner/Admin/Super Admin) yang dapat ditugaskan.');
        }

        $record = DB::transaction(function () use ($event, $actor, $staffUser, $assignment, $status, $ipAddress): EventStaff {
            $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($lockedEvent->status === Event::STATUS_CANCELLED) {
                throw new DomainException('Tidak dapat menugaskan staf ke event yang sudah dibatalkan.');
            }

            if (EventStaff::where('event_id', $lockedEvent->id)->where('staff_id', $staffUser->id)->exists()) {
                throw new DomainException("{$staffUser->name} sudah ditugaskan pada event ini.");
            }

            $eventStaff = EventStaff::create([
                'event_id'    => $lockedEvent->id,
                'staff_id'    => $staffUser->id,
                'assignment'  => $assignment,
                'assigned_at' => now(),
                'status'      => $status,
            ]);

            $this->recordActivity(
                $lockedEvent,
                $actor,
                'staff_assigned',
                "{$staffUser->name} ditugaskan sebagai '{$assignment}'.",
                customerVisible: $staffUser->isWeddingPlanner(),
                ipAddress: $ipAddress
            );

            return $eventStaff;
        });

        $staffUser->notify(new EventActivityNotification(
            $event,
            'Penugasan Event Baru',
            "Anda ditugaskan sebagai {$assignment} pada event {$event->event_name}."
        ));

        return $record;
    }

    public function updateStaffAssignment(
        Event $event,
        EventStaff $eventStaff,
        User $actor,
        string $assignment,
        string $status,
        ?string $ipAddress = null
    ): EventStaff {
        if ((int) $eventStaff->event_id !== (int) $event->id) {
            throw new DomainException('Data penugasan tidak sesuai dengan event ini.');
        }

        $updated = DB::transaction(function () use ($event, $eventStaff, $actor, $assignment, $status, $ipAddress): EventStaff {
            $eventStaff->update([
                'assignment' => $assignment,
                'status'     => $status,
            ]);

            $staffName = $eventStaff->staff?->name ?? 'Staf';
            $this->recordActivity(
                $event,
                $actor,
                'staff_updated',
                "Penugasan {$staffName} diperbarui menjadi '{$assignment}' ({$status}).",
                customerVisible: false,
                ipAddress: $ipAddress
            );

            return $eventStaff->fresh('staff');
        });

        if ($updated->staff) {
            $updated->staff->notify(new EventActivityNotification(
                $event,
                'Perubahan Penugasan Event',
                "Penugasan Anda pada event {$event->event_name} diperbarui menjadi {$assignment}."
            ));
        }

        return $updated;
    }

    public function removeStaff(Event $event, EventStaff $eventStaff, User $actor, ?string $ipAddress = null): void
    {
        if ((int) $eventStaff->event_id !== (int) $event->id) {
            throw new DomainException('Data penugasan tidak sesuai dengan event ini.');
        }

        $staffUser = $eventStaff->staff;

        DB::transaction(function () use ($event, $eventStaff, $actor, $staffUser, $ipAddress): void {
            $staffName = $staffUser?->name ?? 'Staf';
            $eventStaff->delete();

            $this->recordActivity(
                $event,
                $actor,
                'staff_removed',
                "Penugasan {$staffName} dilepas dari event.",
                customerVisible: false,
                ipAddress: $ipAddress
            );
        });

        if ($staffUser) {
            $staffUser->notify(new EventActivityNotification(
                $event,
                'Penugasan Event Berakhir',
                "Penugasan Anda pada event {$event->event_name} telah dilepas oleh administrator."
            ));
        }
    }

    /**
     * Assign a vendor to an event without duplicates or touching customer financial data.
     *
     * @throws DomainException
     */
    public function assignVendor(Event $event, User $actor, array $data, ?string $ipAddress = null): EventVendor
    {
        $vendor = Vendor::findOrFail($data['vendor_id']);

        if (! $vendor->isActive()) {
            throw new DomainException("Vendor '{$vendor->name}' sedang nonaktif dan tidak dapat ditugaskan ke event baru.");
        }

        return DB::transaction(function () use ($event, $actor, $vendor, $data, $ipAddress): EventVendor {
            $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($lockedEvent->status === Event::STATUS_CANCELLED) {
                throw new DomainException('Tidak dapat menambahkan vendor ke event yang dibatalkan.');
            }

            if (EventVendor::where('event_id', $lockedEvent->id)->where('vendor_id', $vendor->id)->exists()) {
                throw new DomainException("Vendor '{$vendor->name}' sudah terhubung dengan event ini.");
            }

            $eventVendor = EventVendor::create([
                'event_id'                 => $lockedEvent->id,
                'vendor_id'                => $vendor->id,
                'vendor_name_snapshot'     => $vendor->name,
                'vendor_category_snapshot' => $vendor->category,
                'service_description'      => $data['service_description'] ?? null,
                'agreed_price'             => $data['agreed_price'] ?? null,
                'status'                   => $data['status'] ?? 'assigned',
            ]);

            $this->recordActivity(
                $lockedEvent,
                $actor,
                'vendor_assigned',
                "Vendor '{$vendor->name}' ditugaskan ke event.",
                customerVisible: true,
                ipAddress: $ipAddress
            );

            return $eventVendor;
        });
    }

    public function updateVendor(Event $event, EventVendor $eventVendor, User $actor, array $data, ?string $ipAddress = null): EventVendor
    {
        if ((int) $eventVendor->event_id !== (int) $event->id) {
            throw new DomainException('Relasi vendor tidak sesuai dengan event ini.');
        }

        return DB::transaction(function () use ($event, $eventVendor, $actor, $data, $ipAddress): EventVendor {
            $eventVendor->update([
                'service_description' => $data['service_description'] ?? null,
                'agreed_price'        => $data['agreed_price'] ?? null,
                'status'              => $data['status'],
            ]);

            $vendorName = $eventVendor->vendor?->name ?? 'Vendor';
            $this->recordActivity(
                $event,
                $actor,
                'vendor_updated',
                "Status penugasan vendor '{$vendorName}' diubah menjadi '{$data['status']}'.",
                customerVisible: true,
                ipAddress: $ipAddress
            );

            return $eventVendor->fresh('vendor');
        });
    }

    public function removeVendor(Event $event, EventVendor $eventVendor, User $actor, ?string $ipAddress = null): void
    {
        if ((int) $eventVendor->event_id !== (int) $event->id) {
            throw new DomainException('Relasi vendor tidak sesuai dengan event ini.');
        }

        DB::transaction(function () use ($event, $eventVendor, $actor, $ipAddress): void {
            $vendorName = $eventVendor->vendor?->name ?? 'Vendor';
            $eventVendor->delete();

            $this->recordActivity(
                $event,
                $actor,
                'vendor_removed',
                "Relasi vendor '{$vendorName}' dihapus dari event (master vendor tetap dipertahankan).",
                customerVisible: false,
                ipAddress: $ipAddress
            );
        });
    }

    public function recordActivity(
        Event $event,
        User $actor,
        string $action,
        string $description,
        bool $customerVisible = false,
        ?string $ipAddress = null
    ): void {
        EventActivityLog::create([
            'event_id'            => $event->id,
            'user_id'             => $actor->id,
            'action'              => $action,
            'description'         => $description,
            'is_customer_visible' => $customerVisible,
        ]);

        AuditLog::create([
            'user_id'     => $actor->id,
            'action'      => $action,
            'module'      => 'events',
            'description' => "[Event #{$event->id}] {$description}",
            'ip_address'  => $ipAddress,
        ]);
    }

    protected function notifyAdmins(Event $event, string $title, string $message): void
    {
        $admins = User::whereHas('role', fn ($q) => $q->whereIn('slug', [Role::SUPER_ADMIN, Role::ADMIN]))
            ->where('is_active', true)
            ->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new EventActivityNotification($event, $title, $message));
        }
    }

    protected function notifyStakeholders(Event $event, string $title, string $message): void
    {
        $recipients = collect($event->staff)->filter(fn (User $u) => $u->is_active);
        if ($event->booking?->customer?->user && $event->booking->customer->user->is_active) {
            $recipients->push($event->booking->customer->user);
        }

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients->unique('id'), new EventActivityNotification($event, $title, $message));
        }
    }
}

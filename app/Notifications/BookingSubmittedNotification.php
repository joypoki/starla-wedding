<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookingSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected Booking $booking,
        protected bool $forAdmin = false
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $message = $this->forAdmin
            ? "Pengajuan booking baru {$this->booking->booking_code} untuk paket {$this->booking->package_name_snapshot}."
            : "Pengajuan booking Anda ({$this->booking->booking_code}) untuk paket {$this->booking->package_name_snapshot} telah diterima dan menunggu verifikasi.";

        return [
            'booking_id'   => $this->booking->id,
            'booking_code' => $this->booking->booking_code,
            'status'       => $this->booking->status,
            'event_date'   => $this->booking->event_date?->format('Y-m-d'),
            'message'      => $message,
        ];
    }
}

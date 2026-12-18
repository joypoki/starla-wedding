<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookingStatusUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected Booking $booking,
        protected ?string $reason = null
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $label = $this->booking->statusLabel();
        $message = "Status booking {$this->booking->booking_code} diperbarui menjadi: {$label}.";

        if (! empty($this->reason)) {
            $message .= " Catatan: {$this->reason}";
        }

        return [
            'booking_id'   => $this->booking->id,
            'booking_code' => $this->booking->booking_code,
            'status'       => $this->booking->status,
            'status_label' => $label,
            'reason'       => $this->reason,
            'message'      => $message,
        ];
    }
}

<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PaymentSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(protected Payment $payment) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'payment_id'     => $this->payment->id,
            'payment_code'   => $this->payment->payment_code,
            'invoice_number' => $this->payment->invoice?->invoice_number,
            'amount'         => $this->payment->amount,
            'message'        => "Pembayaran {$this->payment->payment_code} untuk invoice {$this->payment->invoice?->invoice_number} sebesar Rp " . number_format((float) $this->payment->amount, 0, ',', '.') . ' menunggu verifikasi.',
        ];
    }
}

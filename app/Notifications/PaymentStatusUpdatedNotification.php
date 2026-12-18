<?php

namespace App\Notifications;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PaymentStatusUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected Payment $payment,
        protected Invoice $invoice
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        if ($this->payment->isVerified()) {
            $suffix = $this->invoice->status === Invoice::STATUS_PAID
                ? ' Invoice Anda kini berstatus Lunas.'
                : ' Sisa tagihan: Rp ' . number_format((float) $this->invoice->remainingAmount(), 0, ',', '.') . '.';

            $message = "Pembayaran {$this->payment->payment_code} untuk invoice {$this->invoice->invoice_number} telah diverifikasi.{$suffix}";
        } else {
            $message = "Pembayaran {$this->payment->payment_code} untuk invoice {$this->invoice->invoice_number} ditolak. Alasan: {$this->payment->rejection_reason}";
        }

        return [
            'payment_id'     => $this->payment->id,
            'payment_code'   => $this->payment->payment_code,
            'invoice_id'     => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'payment_status' => $this->payment->status,
            'invoice_status' => $this->invoice->status,
            'message'        => $message,
        ];
    }
}

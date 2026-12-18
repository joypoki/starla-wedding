<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class InvoiceIssuedNotification extends Notification
{
    use Queueable;

    public function __construct(protected Invoice $invoice) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'invoice_id'     => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'booking_code'   => $this->invoice->booking?->booking_code,
            'total_amount'   => $this->invoice->total_amount,
            'due_date'       => $this->invoice->due_date?->format('Y-m-d'),
            'message'        => "Invoice {$this->invoice->invoice_number} sebesar Rp " . number_format((float) $this->invoice->total_amount, 0, ',', '.') . ' telah diterbitkan.',
        ];
    }
}

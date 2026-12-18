<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    /**
     * Display all invoices belonging to the authenticated customer.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewOwnAny', Invoice::class);

        $user       = $request->user();
        $customerId = $user->customer?->id;
        $status     = $request->query('status');

        $baseQuery = Invoice::when(
            $customerId !== null,
            fn ($q) => $q->whereHas('booking', fn ($bq) => $bq->where('customer_id', $customerId)),
            fn ($q) => $q->whereRaw('1 = 0')
        );

        $allInvoices = (clone $baseQuery)->with('payments')->get();

        $totalTagihanCents = $allInvoices
            ->where('status', '!=', Invoice::STATUS_CANCELLED)
            ->sum(fn (Invoice $inv) => Invoice::toCents($inv->total_amount));
        $totalVerifiedCents = $allInvoices
            ->where('status', '!=', Invoice::STATUS_CANCELLED)
            ->sum(fn (Invoice $inv) => $inv->verifiedPaidCents());
        $totalRemainingCents = max(0, $totalTagihanCents - $totalVerifiedCents);

        $stats = [
            'total'          => $allInvoices->count(),
            'unpaid'         => $allInvoices->where('status', Invoice::STATUS_UNPAID)->count(),
            'partial'        => $allInvoices->where('status', Invoice::STATUS_PARTIAL)->count(),
            'paid'           => $allInvoices->where('status', Invoice::STATUS_PAID)->count(),
            'total_paid'     => Invoice::fromCents($totalVerifiedCents),
            'total_remaining'=> Invoice::fromCents($totalRemainingCents),
        ];

        $listQuery = (clone $baseQuery)->with(['booking.package', 'payments']);

        if (in_array($status, Invoice::statuses(), true)) {
            $listQuery->where('status', $status);
        }

        $invoices = $listQuery->orderByDesc('created_at')->paginate(10)->withQueryString();

        return view('customer.invoices.index', compact('invoices', 'stats', 'status'));
    }

    /**
     * Display detailed invoice, payment instructions, and transaction history.
     */
    public function show(Invoice $invoice): View
    {
        $this->authorize('view', $invoice);

        $invoice->load(['booking.customer.user', 'booking.bookingItems', 'payments.verifier']);

        return view('customer.invoices.show', [
            'invoice'      => $invoice,
            'bankTransfer' => config('payment.manual_transfer'),
        ]);
    }

    /**
     * Render A4 print-friendly invoice view.
     */
    public function print(Invoice $invoice): View
    {
        $this->authorize('print', $invoice);

        $invoice->load(['booking.customer.user', 'booking.bookingItems', 'payments']);

        return view('invoices.print', [
            'invoice'      => $invoice,
            'bankTransfer' => config('payment.manual_transfer'),
        ]);
    }
}

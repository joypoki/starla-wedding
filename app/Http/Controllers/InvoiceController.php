<?php

namespace App\Http\Controllers;

use App\Http\Requests\Invoice\CancelInvoiceRequest;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\InvoiceManagementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(
        protected InvoiceManagementService $invoiceService
    ) {}

    /**
     * Display all invoices & financial summary for Admin and Super Admin.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Invoice::class);

        $search   = trim((string) $request->query('search', ''));
        $status   = $request->query('status');
        $dateFrom = $request->query('date_from');
        $dateTo   = $request->query('date_to');

        $allInvoices = Invoice::with('payments')->get();

        $totalInvoicedCents = $allInvoices
            ->where('status', '!=', Invoice::STATUS_CANCELLED)
            ->sum(fn (Invoice $inv) => Invoice::toCents($inv->total_amount));
        $totalVerifiedCents = $allInvoices
            ->where('status', '!=', Invoice::STATUS_CANCELLED)
            ->sum(fn (Invoice $inv) => $inv->verifiedPaidCents());
        $totalPendingCents = $allInvoices
            ->where('status', '!=', Invoice::STATUS_CANCELLED)
            ->sum(fn (Invoice $inv) => $inv->pendingPaidCents());
        $totalRemainingCents = max(0, $totalInvoicedCents - $totalVerifiedCents);

        $stats = [
            'total_invoices'   => $allInvoices->count(),
            'total_billed'     => Invoice::fromCents($totalInvoicedCents),
            'total_verified'   => Invoice::fromCents($totalVerifiedCents),
            'total_pending'    => Invoice::fromCents($totalPendingCents),
            'total_remaining'  => Invoice::fromCents($totalRemainingCents),
            'paid_count'       => $allInvoices->where('status', Invoice::STATUS_PAID)->count(),
            'unpaid_count'     => $allInvoices->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL, Invoice::STATUS_OVERDUE])->count(),
        ];

        $query = Invoice::with(['booking.customer.user', 'payments']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('booking', function ($bq) use ($search) {
                      $bq->where('booking_code', 'like', "%{$search}%")
                         ->orWhere('package_name_snapshot', 'like', "%{$search}%")
                         ->orWhereHas('customer.user', function ($uq) use ($search) {
                             $uq->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                         });
                  });
            });
        }

        if (in_array($status, Invoice::statuses(), true)) {
            $query->where('status', $status);
        }

        if (! empty($dateFrom)) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if (! empty($dateTo)) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $invoices = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('invoices.index', compact('invoices', 'stats', 'search', 'status', 'dateFrom', 'dateTo'));
    }

    /**
     * Display detailed invoice for Admin and Super Admin.
     */
    public function show(Invoice $invoice): View
    {
        $this->authorize('view', $invoice);

        $invoice->load(['booking.customer.user', 'booking.bookingItems', 'payments.verifier', 'payments.submitter']);

        return view('invoices.show', [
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

    /**
     * Idempotently generate an invoice for a confirmed booking.
     */
    public function generateFromBooking(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('generateForBooking', [Invoice::class, $booking]);

        try {
            $invoice = $this->invoiceService->issueForConfirmedBooking($booking, $request->user(), $request->ip());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', "Invoice {$invoice->invoice_number} tersedia.");
    }

    /**
     * Cancel an invoice when no verified payments exist.
     */
    public function cancel(CancelInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('cancel', $invoice);

        try {
            $this->invoiceService->cancelInvoice(
                $invoice,
                $request->user(),
                $request->validated('cancellation_reason'),
                $request->ip()
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', "Invoice {$invoice->invoice_number} berhasil dibatalkan.");
    }
}

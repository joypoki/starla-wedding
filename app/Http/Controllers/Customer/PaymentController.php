<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentManagementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentManagementService $paymentService
    ) {}

    /**
     * Display authenticated customer's payment history.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewOwnAny', Payment::class);

        $customerId = $request->user()->customer?->id;
        $status     = $request->query('status');

        $query = Payment::with(['invoice.booking'])
            ->when(
                $customerId !== null,
                fn ($q) => $q->whereHas('invoice.booking', fn ($bq) => $bq->where('customer_id', $customerId)),
                fn ($q) => $q->whereRaw('1 = 0')
            );

        if (in_array($status, Payment::statuses(), true)) {
            $query->where('status', $status);
        }

        $payments = $query->orderByDesc('created_at')->paginate(12)->withQueryString();

        return view('customer.payments.index', compact('payments', 'status'));
    }

    /**
     * Show payment submission form for customer's payable invoice.
     */
    public function create(Invoice $invoice): View
    {
        $this->authorize('submitPayment', $invoice);

        $invoice->load(['booking', 'payments']);

        return view('customer.payments.create', [
            'invoice'        => $invoice,
            'paymentMethods' => Payment::paymentMethods(),
            'bankTransfer'   => config('payment.manual_transfer'),
        ]);
    }

    /**
     * Store customer's manual payment submission and proof file securely.
     */
    public function store(StorePaymentRequest $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('submitPayment', $invoice);

        try {
            $payment = $this->paymentService->submitPayment(
                $invoice,
                $request->user(),
                $request->validated(),
                $request->file('proof_image'),
                $request->ip()
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['payment' => $e->getMessage()]);
        }

        return redirect()
            ->route('customer.invoices.show', $invoice)
            ->with('status', "Pengajuan pembayaran {$payment->payment_code} berhasil dikirim dan menunggu verifikasi.");
    }

    /**
     * Show individual payment detail for the owning customer.
     */
    public function show(Payment $payment): View
    {
        $this->authorize('view', $payment);

        $payment->load(['invoice.booking.customer.user', 'verifier']);

        return view('customer.payments.show', compact('payment'));
    }
}

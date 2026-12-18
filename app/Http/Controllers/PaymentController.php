<?php

namespace App\Http\Controllers;

use App\Http\Requests\Payment\VerifyPaymentRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentManagementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentManagementService $paymentService
    ) {}

    /**
     * Display payment verification queue and transaction history for Admin/Super Admin.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Payment::class);

        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $allPayments = Payment::all(['status', 'amount']);
        $stats = [
            'pending_count'   => $allPayments->where('status', Payment::STATUS_PENDING)->count(),
            'verified_count'  => $allPayments->where('status', Payment::STATUS_VERIFIED)->count(),
            'rejected_count'  => $allPayments->where('status', Payment::STATUS_REJECTED)->count(),
            'verified_total'  => Invoice::fromCents($allPayments->where('status', Payment::STATUS_VERIFIED)->sum(fn (Payment $p) => Invoice::toCents($p->amount))),
            'pending_total'   => Invoice::fromCents($allPayments->where('status', Payment::STATUS_PENDING)->sum(fn (Payment $p) => Invoice::toCents($p->amount))),
        ];

        $query = Payment::with(['invoice.booking.customer.user', 'verifier']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('payment_code', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhereHas('invoice', function ($iq) use ($search) {
                      $iq->where('invoice_number', 'like', "%{$search}%")
                         ->orWhereHas('booking.customer.user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
                  });
            });
        }

        if (in_array($status, Payment::statuses(), true)) {
            $query->where('status', $status);
        }

        $payments = $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('payments.index', compact('payments', 'stats', 'search', 'status'));
    }

    /**
     * Display payment detail and verification controls for Admin/Super Admin.
     */
    public function show(Payment $payment): View
    {
        $this->authorize('view', $payment);

        $payment->load(['invoice.booking.customer.user', 'invoice.payments', 'verifier', 'submitter']);

        return view('payments.show', compact('payment'));
    }

    /**
     * Verify or reject a pending payment.
     */
    public function verify(VerifyPaymentRequest $request, Payment $payment): RedirectResponse
    {
        $this->authorize('verify', $payment);

        $validated = $request->validated();

        try {
            $processed = $this->paymentService->processVerification(
                $payment,
                $request->user(),
                $validated['decision'],
                $validated['rejection_reason'] ?? null,
                $request->ip()
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $msg = $processed->isVerified()
            ? "Pembayaran {$processed->payment_code} berhasil diverifikasi."
            : "Pembayaran {$processed->payment_code} telah ditolak.";

        return redirect()->route('payments.show', $processed)->with('status', $msg);
    }

    /**
     * Serve protected payment proof file strictly to authorized users (owning customer or Admin/Super Admin).
     */
    public function proof(Payment $payment): StreamedResponse
    {
        $this->authorize('viewProof', $payment);

        if (blank($payment->proof_image) || ! Storage::disk('local')->exists($payment->proof_image)) {
            abort(404, 'Bukti pembayaran tidak ditemukan.');
        }

        return Storage::disk('local')->response($payment->proof_image);
    }
}

<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class FinancialReportService
{
    public function __construct(
        protected PeriodFilterService $periodService
    ) {}

    /**
     * Build strictly reconciled financial metrics using integer cents math (no floats).
     */
    public function summarize(array $period): array
    {
        $verifiedPaymentsQuery = $this->applyVerifiedPeriodFilter(
            Payment::query()->where('status', Payment::STATUS_VERIFIED),
            $period
        );
        $verifiedPayments = $verifiedPaymentsQuery->get(['id', 'invoice_id', 'amount', 'verified_at', 'payment_date', 'created_at']);
        $verifiedCents    = $verifiedPayments->sum(fn (Payment $p) => Invoice::toCents($p->amount));

        $pendingPaymentsQuery = $this->periodService->applyDatetimeRange(
            Payment::query()->where('status', Payment::STATUS_PENDING),
            'payment_date',
            $period
        );
        $pendingPayments = $pendingPaymentsQuery->get(['id', 'amount']);
        $pendingCents    = $pendingPayments->sum(fn (Payment $p) => Invoice::toCents($p->amount));

        $rejectedPaymentsQuery = $this->periodService->applyDatetimeRange(
            Payment::query()->where('status', Payment::STATUS_REJECTED),
            'payment_date',
            $period
        );
        $rejectedPayments = $rejectedPaymentsQuery->get(['id', 'amount']);
        $rejectedCents    = $rejectedPayments->sum(fn (Payment $p) => Invoice::toCents($p->amount));

        // Invoices: separate cancelled invoices completely from active receivables.
        $invoicesQuery = $this->applyInvoicePeriodFilter(
            Invoice::query()->with(['payments' => fn ($q) => $q->where('status', Payment::STATUS_VERIFIED)]),
            $period
        );
        $allInvoices       = $invoicesQuery->get();
        $activeInvoices    = $allInvoices->where('status', '!=', Invoice::STATUS_CANCELLED);
        $cancelledInvoices = $allInvoices->where('status', Invoice::STATUS_CANCELLED);

        $totalBilledCents     = 0;
        $totalRemainingCents  = 0;
        $paidAmountCents      = 0;
        $partialAmountCents   = 0;
        $unpaidAmountCents    = 0;
        $paidCount            = 0;
        $partialCount         = 0;
        $unpaidCount          = 0;
        $overdueCount         = 0;
        $exceptions           = [];

        foreach ($activeInvoices as $invoice) {
            $invoiceTotalCents = Invoice::toCents($invoice->total_amount);
            $paidForInvCents   = $invoice->verifiedPaidCents();
            $remainingCents    = max(0, $invoiceTotalCents - $paidForInvCents);

            $totalBilledCents    += $invoiceTotalCents;
            $totalRemainingCents += $remainingCents;

            if ($paidForInvCents > $invoiceTotalCents) {
                $exceptions[] = "Invoice {$invoice->invoice_number} memiliki pembayaran terverifikasi melebihi total tagihan.";
            }

            if ($invoice->status === Invoice::STATUS_PAID || ($invoiceTotalCents > 0 && $remainingCents === 0)) {
                $paidCount++;
                $paidAmountCents += $invoiceTotalCents;
            } elseif ($paidForInvCents > 0) {
                $partialCount++;
                $partialAmountCents += $invoiceTotalCents;
            } else {
                $unpaidCount++;
                $unpaidAmountCents += $invoiceTotalCents;
            }

            if ($invoice->isOverdue()) {
                $overdueCount++;
            }
        }

        $cancelledAmountCents = 0;
        foreach ($cancelledInvoices as $cancelledInvoice) {
            $cancelledAmountCents += Invoice::toCents($cancelledInvoice->total_amount);
            if ($cancelledInvoice->verifiedPaidCents() > 0) {
                $exceptions[] = "Invoice dibatalkan {$cancelledInvoice->invoice_number} masih tercatat memiliki pembayaran terverifikasi.";
            }
        }

        return [
            'verified_revenue_cents'    => $verifiedCents,
            'verified_revenue'          => Invoice::fromCents($verifiedCents),
            'verified_payment_count'    => $verifiedPayments->count(),
            'pending_payment_cents'     => $pendingCents,
            'pending_payment_total'     => Invoice::fromCents($pendingCents),
            'pending_payment_count'     => $pendingPayments->count(),
            'rejected_payment_cents'    => $rejectedCents,
            'rejected_payment_total'    => Invoice::fromCents($rejectedCents),
            'rejected_payment_count'    => $rejectedPayments->count(),
            'active_invoices_count'     => $activeInvoices->count(),
            'total_billed_cents'        => $totalBilledCents,
            'total_billed'              => Invoice::fromCents($totalBilledCents),
            'remaining_balance_cents'   => $totalRemainingCents,
            'remaining_balance'         => Invoice::fromCents($totalRemainingCents),
            'paid_invoices_count'       => $paidCount,
            'paid_invoices_amount'      => Invoice::fromCents($paidAmountCents),
            'partial_invoices_count'    => $partialCount,
            'partial_invoices_amount'   => Invoice::fromCents($partialAmountCents),
            'unpaid_invoices_count'     => $unpaidCount,
            'unpaid_invoices_amount'    => Invoice::fromCents($unpaidAmountCents),
            'overdue_invoices_count'    => $overdueCount,
            'cancelled_invoices_count'  => $cancelledInvoices->count(),
            'cancelled_invoices_amount' => Invoice::fromCents($cancelledAmountCents),
            'reconciliation_exceptions' => $exceptions,
        ];
    }

    /**
     * Build daily, monthly, and yearly verified revenue series in application timezone.
     */
    public function revenueSeries(array $period): array
    {
        $tz = (string) config('app.timezone', 'Asia/Jakarta');

        $payments = $this->applyVerifiedPeriodFilter(
            Payment::query()->where('status', Payment::STATUS_VERIFIED),
            $period
        )->get(['id', 'amount', 'verified_at', 'payment_date', 'created_at']);

        $dailyBuckets   = [];
        $monthlyBuckets = [];
        $yearlyBuckets  = [];

        foreach ($payments as $payment) {
            $rawDate = $payment->verified_at ?? $payment->payment_date ?? $payment->created_at;
            if (! $rawDate) {
                continue;
            }

            $dt    = Carbon::parse($rawDate)->timezone($tz);
            $cents = Invoice::toCents($payment->amount);

            $dayKey   = $dt->format('Y-m-d');
            $monthKey = $dt->format('Y-m');
            $yearKey  = $dt->format('Y');

            $dailyBuckets[$dayKey]     = ($dailyBuckets[$dayKey] ?? 0) + $cents;
            $monthlyBuckets[$monthKey] = ($monthlyBuckets[$monthKey] ?? 0) + $cents;
            $yearlyBuckets[$yearKey]   = ($yearlyBuckets[$yearKey] ?? 0) + $cents;
        }

        ksort($dailyBuckets);
        ksort($monthlyBuckets);
        ksort($yearlyBuckets);

        $daily = [];
        foreach ($dailyBuckets as $key => $cents) {
            $daily[] = [
                'key'    => $key,
                'label'  => Carbon::parse($key, $tz)->translatedFormat('d M Y'),
                'cents'  => $cents,
                'amount' => Invoice::fromCents($cents),
                'value'  => round($cents / 100, 2),
            ];
        }

        $monthly = [];
        foreach ($monthlyBuckets as $key => $cents) {
            $monthly[] = [
                'key'    => $key,
                'label'  => Carbon::createFromFormat('Y-m', $key, $tz)->translatedFormat('M Y'),
                'cents'  => $cents,
                'amount' => Invoice::fromCents($cents),
                'value'  => round($cents / 100, 2),
            ];
        }

        $yearly = [];
        foreach ($yearlyBuckets as $key => $cents) {
            $yearly[] = [
                'key'    => $key,
                'label'  => $key,
                'cents'  => $cents,
                'amount' => Invoice::fromCents($cents),
                'value'  => round($cents / 100, 2),
            ];
        }

        // Period-over-period comparison when bounded range is active.
        $currentCents      = $payments->sum(fn (Payment $p) => Invoice::toCents($p->amount));
        $previousCents     = null;
        $comparisonPercent = null;

        if (! empty($period['start']) && ! empty($period['end'])) {
            $daysSpan  = max(1, (int) $period['start']->diffInDays($period['end']) + 1);
            $prevEnd   = $period['start']->subSecond();
            $prevStart = $period['start']->subDays($daysSpan)->startOfDay();

            $prevPeriod = ['start' => $prevStart, 'end' => $prevEnd];
            $prevPayments = $this->applyVerifiedPeriodFilter(
                Payment::query()->where('status', Payment::STATUS_VERIFIED),
                $prevPeriod
            )->get(['amount']);

            $previousCents = $prevPayments->sum(fn (Payment $p) => Invoice::toCents($p->amount));
            if ($previousCents > 0) {
                $comparisonPercent = round((($currentCents - $previousCents) / $previousCents) * 100, 1);
            }
        }

        return [
            'daily'              => $daily,
            'monthly'            => $monthly,
            'yearly'             => $yearly,
            'previous_cents'     => $previousCents,
            'previous_amount'    => $previousCents !== null ? Invoice::fromCents($previousCents) : null,
            'comparison_percent' => $comparisonPercent,
        ];
    }

    public function invoiceQuery(array $period, array $filters = []): Builder
    {
        $query = $this->applyInvoicePeriodFilter(
            Invoice::with(['booking.customer.user', 'payments' => fn ($q) => $q->where('status', Payment::STATUS_VERIFIED)]),
            $period
        );

        if (! empty($filters['status']) && in_array($filters['status'], Invoice::statuses(), true)) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('issued_at')->orderByDesc('id');
    }

    public function paymentQuery(array $period, array $filters = []): Builder
    {
        $status = $filters['status'] ?? null;

        $query = Payment::with(['invoice.booking.customer.user', 'verifier']);

        if ($status === Payment::STATUS_VERIFIED) {
            $this->applyVerifiedPeriodFilter($query, $period);
        } else {
            $this->periodService->applyDatetimeRange($query, 'payment_date', $period);
        }

        if (! empty($status) && in_array($status, Payment::statuses(), true)) {
            $query->where('status', $status);
        }

        return $query->orderByDesc('payment_date')->orderByDesc('id');
    }

    protected function applyVerifiedPeriodFilter(Builder $query, array $period): Builder
    {
        if (empty($period['start']) && empty($period['end'])) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($period) {
            $q->where(function (Builder $vq) use ($period) {
                $vq->whereNotNull('verified_at');
                $this->periodService->applyDatetimeRange($vq, 'verified_at', $period);
            })->orWhere(function (Builder $fq) use ($period) {
                $fq->whereNull('verified_at');
                $this->periodService->applyDatetimeRange($fq, 'payment_date', $period);
            });
        });
    }

    protected function applyInvoicePeriodFilter(Builder $query, array $period): Builder
    {
        if (empty($period['start']) && empty($period['end'])) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($period) {
            $q->where(function (Builder $iq) use ($period) {
                $iq->whereNotNull('issued_at');
                $this->periodService->applyDatetimeRange($iq, 'issued_at', $period);
            })->orWhere(function (Builder $cq) use ($period) {
                $cq->whereNull('issued_at');
                $this->periodService->applyDatetimeRange($cq, 'created_at', $period);
            });
        });
    }
}

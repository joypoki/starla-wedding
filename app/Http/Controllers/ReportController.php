<?php

namespace App\Http\Controllers;

use App\Http\Requests\Report\ReportFilterRequest;
use App\Models\Booking;
use App\Models\Invoice;
use App\Services\CsvExportService;
use App\Services\FinancialReportService;
use App\Services\OperationalReportService;
use App\Services\PeriodFilterService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const REPORT_TYPES = [
        'bookings',
        'financial',
        'invoices',
        'payments',
        'events',
        'packages',
        'vendors',
        'activities',
    ];

    public function __construct(
        protected PeriodFilterService $periodService,
        protected FinancialReportService $financialService,
        protected OperationalReportService $operationalService,
        protected CsvExportService $csvService
    ) {}

    public function index(ReportFilterRequest $request): View
    {
        Gate::authorize('reports.company');

        $period    = $this->periodService->resolve($request, 'all');
        $financial = $this->financialService->summarize($period);
        $bookings  = $this->operationalService->bookingReport($period, $request->validated())['stats'];
        $events    = $this->operationalService->eventReport($request->user(), $period)['stats'];
        $packages  = $this->operationalService->packageAndServiceReport($period)['stats'];
        $vendors   = $this->operationalService->vendorAndPortfolioReport($period)['stats'];

        return view('reports.index', compact(
            'period',
            'financial',
            'bookings',
            'events',
            'packages',
            'vendors'
        ));
    }

    public function bookings(ReportFilterRequest $request): View
    {
        Gate::authorize('reports.company');

        $period  = $this->periodService->resolve($request, 'all');
        $filters = $request->only(['status', 'package_id', 'customer_id', 'date_basis']);
        $report  = $this->operationalService->bookingReport($period, $filters);

        $bookings = $report['query']->paginate(15)->withQueryString();

        return view('reports.bookings', [
            'period'    => $period,
            'filters'   => $filters,
            'stats'     => $report['stats'],
            'charts'    => $report['charts'],
            'byMonth'   => $report['byMonth'],
            'byYear'    => $report['byYear'],
            'packages'  => $report['packages'],
            'customers' => $report['customers'],
            'dateBasis' => $report['dateBasis'],
            'bookings'  => $bookings,
        ]);
    }

    public function financial(ReportFilterRequest $request): View
    {
        Gate::authorize('reports.financial');

        $period  = $this->periodService->resolve($request, 'all');
        $summary = $this->financialService->summarize($period);
        $series  = $this->financialService->revenueSeries($period);

        $recentVerifiedPayments = $this->financialService
            ->paymentQuery($period, ['status' => 'verified'])
            ->paginate(12)
            ->withQueryString();

        return view('reports.financial', compact(
            'period',
            'summary',
            'series',
            'recentVerifiedPayments'
        ));
    }

    public function invoices(ReportFilterRequest $request): View
    {
        Gate::authorize('reports.financial');

        $period  = $this->periodService->resolve($request, 'all');
        $filters = $request->only(['status']);
        $summary = $this->financialService->summarize($period);
        $invoices = $this->financialService->invoiceQuery($period, $filters)->paginate(15)->withQueryString();

        return view('reports.invoices', compact('period', 'filters', 'summary', 'invoices'));
    }

    public function payments(ReportFilterRequest $request): View
    {
        Gate::authorize('reports.financial');

        $period   = $this->periodService->resolve($request, 'all');
        $filters  = $request->only(['status']);
        $summary  = $this->financialService->summarize($period);
        $payments = $this->financialService->paymentQuery($period, $filters)->paginate(15)->withQueryString();

        return view('reports.payments', compact('period', 'filters', 'summary', 'payments'));
    }

    public function events(ReportFilterRequest $request): View
    {
        Gate::authorize('reports.events');

        $period  = $this->periodService->resolve($request, 'all');
        $filters = $request->only(['status']);
        $report  = $this->operationalService->eventReport($request->user(), $period, $filters);

        return view('reports.events', array_merge($report, compact('period', 'filters')));
    }

    public function packages(ReportFilterRequest $request): View
    {
        Gate::authorize('reports.company');

        $period = $this->periodService->resolve($request, 'all');
        $report = $this->operationalService->packageAndServiceReport($period);

        return view('reports.packages', array_merge($report, ['period' => $period]));
    }

    public function vendors(ReportFilterRequest $request): View
    {
        Gate::authorize('reports.company');

        $period = $this->periodService->resolve($request, 'all');
        $report = $this->operationalService->vendorAndPortfolioReport($period);

        return view('reports.vendors', array_merge($report, ['period' => $period]));
    }

    public function activities(ReportFilterRequest $request): View
    {
        Gate::authorize('reports.activities');

        $period  = $this->periodService->resolve($request, 'all');
        $filters = $request->only(['user_id', 'role_id', 'module']);
        $report  = $this->operationalService->activityReport($request->user(), $period, $filters);

        return view('reports.activities', array_merge($report, compact('period', 'filters')));
    }

    public function print(ReportFilterRequest $request, string $type): View
    {
        if (! in_array($type, self::REPORT_TYPES, true)) {
            abort(404);
        }

        Gate::authorize('reports.export', $type);

        $period = $this->periodService->resolve($request, 'all');
        [$title, $headers, $rows, $summaryNote] = $this->buildReportExportData($request, $type, $period);

        return view('reports.print', compact('type', 'title', 'headers', 'rows', 'summaryNote', 'period'));
    }

    public function export(ReportFilterRequest $request, string $type): StreamedResponse
    {
        if (! in_array($type, self::REPORT_TYPES, true)) {
            abort(404);
        }

        Gate::authorize('reports.export', $type);

        $period = $this->periodService->resolve($request, 'all');
        [$title, $headers, $rows] = $this->buildReportExportData($request, $type, $period);

        $filename      = "starla-laporan-{$type}-" . now()->format('Ymd-His') . '.csv';
        $filterSummary = "period={$period['key']}, start={$period['start_date']}, end={$period['end_date']}";

        return $this->csvService->stream(
            $filename,
            $headers,
            $rows,
            $request->user(),
            $type,
            $filterSummary,
            $request->ip()
        );
    }

    /**
     * Build sanitized tabular data strictly bounded by user authorization and active filters.
     *
     * @return array{0: string, 1: array<int, string>, 2: array<int, array<int, mixed>>, 3: string}
     */
    protected function buildReportExportData(ReportFilterRequest $request, string $type, array $period): array
    {
        $actor = $request->user();

        switch ($type) {
            case 'bookings':
                $filters = $request->only(['status', 'package_id', 'customer_id', 'date_basis']);
                $report  = $this->operationalService->bookingReport($period, $filters);
                $items   = $report['query']->get();

                $rows = $items->map(fn (Booking $b) => [
                    $b->booking_code,
                    $b->customer?->user?->name ?? '-',
                    $b->package_name_snapshot ?: ($b->package?->name ?? '-'),
                    $b->created_at?->format('Y-m-d H:i') ?? '-',
                    $b->event_date?->format('Y-m-d') ?? '-',
                    $b->event_location ?: '-',
                    $b->guest_count ?? 0,
                    $b->package_price_snapshot ?? $b->total_amount,
                    $b->status,
                    $b->reviewed_at?->format('Y-m-d H:i') ?? '-',
                ])->all();

                return [
                    'Laporan Booking STARLA',
                    ['Kode Booking', 'Customer', 'Paket', 'Tanggal Pengajuan', 'Tanggal Acara', 'Lokasi', 'Tamu', 'Nilai Snapshot (Rp)', 'Status', 'Tanggal Review'],
                    $rows,
                    "Total Booking: {$report['stats']['total']} | Confirmed: {$report['stats']['confirmed']} | Rasio Persetujuan (Decided): {$report['stats']['approval_rate_decided']}%",
                ];

            case 'financial':
                $summary  = $this->financialService->summarize($period);
                $payments = $this->financialService->paymentQuery($period, ['status' => 'verified'])->get();

                $rows = $payments->map(fn ($p) => [
                    $p->payment_code,
                    $p->invoice?->invoice_number ?? '-',
                    $p->invoice?->booking?->booking_code ?? '-',
                    $p->invoice?->booking?->customer?->user?->name ?? '-',
                    $p->payment_method,
                    $p->amount,
                    $p->verified_at?->format('Y-m-d H:i') ?? $p->payment_date?->format('Y-m-d H:i'),
                    $p->verifier?->name ?? '-',
                ])->all();

                return [
                    'Laporan Pendapatan Terverifikasi STARLA',
                    ['Kode Pembayaran', 'No. Invoice', 'Kode Booking', 'Customer', 'Metode', 'Nominal (Rp)', 'Tanggal Verifikasi', 'Verifikator'],
                    $rows,
                    "Pendapatan Terverifikasi: Rp " . number_format((float) $summary['verified_revenue'], 0, ',', '.') . " | Sisa Tagihan Aktif: Rp " . number_format((float) $summary['remaining_balance'], 0, ',', '.'),
                ];

            case 'invoices':
                $filters  = $request->only(['status']);
                $summary  = $this->financialService->summarize($period);
                $invoices = $this->financialService->invoiceQuery($period, $filters)->get();

                $rows = $invoices->map(fn (Invoice $inv) => [
                    $inv->invoice_number,
                    $inv->booking?->booking_code ?? '-',
                    $inv->booking?->customer?->user?->name ?? '-',
                    $inv->issued_at?->format('Y-m-d') ?? '-',
                    $inv->due_date?->format('Y-m-d') ?? '-',
                    $inv->total_amount,
                    $inv->verifiedPaidAmount(),
                    $inv->status === Invoice::STATUS_CANCELLED ? '0.00' : $inv->remainingAmount(),
                    $inv->status,
                ])->all();

                return [
                    'Laporan Invoice STARLA',
                    ['No. Invoice', 'Kode Booking', 'Customer', 'Tanggal Terbit', 'Jatuh Tempo', 'Total Tagihan (Rp)', 'Terbayar Verified (Rp)', 'Sisa Tagihan (Rp)', 'Status'],
                    $rows,
                    "Invoice Aktif: {$summary['active_invoices_count']} | Lunas: {$summary['paid_invoices_count']} | Dibatalkan: {$summary['cancelled_invoices_count']}",
                ];

            case 'payments':
                $filters  = $request->only(['status']);
                $payments = $this->financialService->paymentQuery($period, $filters)->get();

                $rows = $payments->map(fn ($p) => [
                    $p->payment_code,
                    $p->invoice?->invoice_number ?? '-',
                    $p->invoice?->booking?->customer?->user?->name ?? '-',
                    $p->payment_date?->format('Y-m-d H:i') ?? '-',
                    $p->payment_method,
                    $p->reference_number ?: '-',
                    $p->amount,
                    $p->status,
                    $p->verified_at?->format('Y-m-d H:i') ?? '-',
                ])->all();

                return [
                    'Laporan Transaksi Pembayaran STARLA',
                    ['Kode Pembayaran', 'No. Invoice', 'Customer', 'Tanggal Bayar', 'Metode', 'Referensi', 'Nominal (Rp)', 'Status', 'Tanggal Verifikasi'],
                    $rows,
                    'Total Baris Transaksi: ' . count($rows),
                ];

            case 'events':
                $filters = $request->only(['status']);
                $report  = $this->operationalService->eventReport($actor, $period, $filters);

                $rows = $report['rows']->map(fn ($r) => [
                    $r['event']->event_name,
                    $r['event']->booking?->booking_code ?? '-',
                    $r['event']->booking?->customer?->user?->name ?? '-',
                    $r['event']->start_date?->format('Y-m-d') ?? '-',
                    $r['event']->venue ?: '-',
                    $r['planners'],
                    $r['event']->status,
                    "{$r['completed_checklist']}/{$r['total_checklist']}",
                    $r['actual_progress'] . '%',
                    $r['vendor_count'],
                ])->all();

                return [
                    'Laporan Event & Wedding Journey STARLA',
                    ['Nama Event', 'Kode Booking', 'Customer', 'Tanggal Acara', 'Lokasi', 'Wedding Planner', 'Status', 'Checklist', 'Progres Aktual', 'Jumlah Vendor'],
                    $rows,
                    "Total Event: {$report['stats']['total']} | Rata-rata Progres: {$report['stats']['avg_progress']}%",
                ];

            case 'packages':
                $report = $this->operationalService->packageAndServiceReport($period);

                $rows = $report['packageRankings']->map(fn ($r) => [
                    $r['package_name'],
                    $r['booking_count'],
                    $r['confirmed_count'],
                    $r['snapshot_value'],
                ])->all();

                return [
                    'Laporan Paket & Layanan STARLA',
                    ['Nama Paket (Snapshot)', 'Total Pengajuan Valid', 'Confirmed/Berjalan', 'Nilai Booking Snapshot (Rp)'],
                    $rows,
                    "Paket Aktif: {$report['stats']['active_packages']} | Layanan Aktif: {$report['stats']['active_services']}",
                ];

            case 'vendors':
                $report = $this->operationalService->vendorAndPortfolioReport($period);

                $rows = $report['vendorUsage']->map(fn ($r) => [
                    $r['vendor_name'],
                    $r['category'],
                    $r['status'],
                    $r['usage_count'],
                ])->all();

                return [
                    'Laporan Penggunaan Vendor & Portofolio STARLA',
                    ['Nama Vendor (Snapshot/Master)', 'Kategori', 'Status Saat Ini', 'Frekuensi Penugasan Event'],
                    $rows,
                    'Catatan: Peringkat didasarkan pada frekuensi penugasan event nyata, bukan penilaian kualitas.',
                ];

            case 'activities':
            default:
                $filters = $request->only(['user_id', 'role_id', 'module']);
                $report  = $this->operationalService->activityReport($actor, $period, $filters);

                $rows = $report['entries']->map(fn ($entry) => [
                    $entry['timestamp']?->format('Y-m-d H:i:s') ?? '-',
                    $entry['actor'],
                    $entry['role'],
                    $entry['source'],
                    $entry['entity_type'],
                    $entry['action'],
                    $entry['description'],
                ])->all();

                return [
                    'Laporan Aktivitas Sistem STARLA',
                    ['Waktu', 'Aktor', 'Role', 'Sumber Log', 'Entitas', 'Aksi', 'Keterangan'],
                    $rows,
                    'Total Aktivitas Ditampilkan: ' . count($rows),
                ];
        }
    }
}

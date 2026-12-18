<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\ChecklistItem;
use App\Models\Event;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Rundown;
use App\Models\Timeline;
use App\Models\User;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class DashboardAnalyticsService
{
    public function __construct(
        protected PeriodFilterService $periodService,
        protected FinancialReportService $financialService
    ) {}

    public function forSuperAdmin(array $period): array
    {
        $tz = (string) config('app.timezone', 'Asia/Jakarta');

        $bookingsQuery = $this->periodService->applyDatetimeRange(Booking::query(), 'created_at', $period);
        $eventsQuery   = $this->periodService->applyDateRange(Event::query(), 'start_date', $period);
        $financial     = $this->financialService->summarize($period);
        $revenueSeries = $this->financialService->revenueSeries($period);

        $stats = [
            'total_users'          => User::count(),
            'total_customers'      => User::whereHas('role', fn ($q) => $q->where('slug', Role::CUSTOMER))->count(),
            'total_admins'         => User::whereHas('role', fn ($q) => $q->where('slug', Role::ADMIN))->count(),
            'total_planners'       => User::whereHas('role', fn ($q) => $q->where('slug', Role::WEDDING_PLANNER))->count(),
            'total_bookings'       => (clone $bookingsQuery)->count(),
            'pending_bookings'     => (clone $bookingsQuery)->where('status', Booking::STATUS_PENDING)->count(),
            'confirmed_bookings'   => (clone $bookingsQuery)->where('status', Booking::STATUS_CONFIRMED)->count(),
            'rejected_bookings'    => (clone $bookingsQuery)->where('status', Booking::STATUS_REJECTED)->count(),
            'cancelled_bookings'   => (clone $bookingsQuery)->where('status', Booking::STATUS_CANCELLED)->count(),
            'total_events'         => (clone $eventsQuery)->count(),
            'active_events'        => (clone $eventsQuery)->whereIn('status', [Event::STATUS_PLANNING, Event::STATUS_PREPARATION, Event::STATUS_READY, Event::STATUS_ONGOING])->count(),
            'completed_events'     => (clone $eventsQuery)->where('status', Event::STATUS_COMPLETED)->count(),
            'active_vendors'       => Vendor::active()->count(),
            'active_packages'      => Package::active()->count(),
            'verified_revenue'     => $financial['verified_revenue'],
            'pending_payments'     => $financial['pending_payment_count'],
            'paid_invoices_count'  => $financial['paid_invoices_count'],
            'remaining_balance'    => $financial['remaining_balance'],
        ];

        $bookingsList = (clone $bookingsQuery)->get(['id', 'status', 'created_at']);
        $eventsList   = (clone $eventsQuery)->with('checklistItems:id,event_id,status')->get();

        $charts = [
            'booking_trend'     => $this->buildMonthlyCountSeries($bookingsList->pluck('created_at'), $tz),
            'booking_status'    => [
                ['label' => 'Pending', 'value' => $stats['pending_bookings'], 'color' => '#D97706'],
                ['label' => 'Confirmed', 'value' => $stats['confirmed_bookings'], 'color' => '#15803D'],
                ['label' => 'Rejected', 'value' => $stats['rejected_bookings'], 'color' => '#DC2626'],
                ['label' => 'Cancelled', 'value' => $stats['cancelled_bookings'], 'color' => '#6B7280'],
            ],
            'booking_approval_vs_submission' => [
                ['label' => 'Pengajuan', 'value' => $stats['total_bookings'], 'color' => '#C9A84C'],
                ['label' => 'Disetujui', 'value' => $stats['confirmed_bookings'], 'color' => '#15803D'],
                ['label' => 'Ditolak', 'value' => $stats['rejected_bookings'], 'color' => '#DC2626'],
            ],
            'revenue_monthly'   => $revenueSeries['monthly'],
            'revenue_yearly'    => $revenueSeries['yearly'],
            'revenue_comparison' => $revenueSeries,
            'event_status'      => $this->buildEventStatusSeries($eventsList),
            'event_progress'    => $this->buildEventProgressBuckets($eventsList),
            'event_schedule'    => $this->buildMonthlyCountSeries($eventsList->pluck('start_date'), $tz),
        ];

        $recentBookings = Booking::with(['customer.user', 'package'])
            ->when(! empty($period['start']) || ! empty($period['end']), fn ($q) => $this->periodService->applyDatetimeRange($q, 'created_at', $period))
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        $recentPayments = Payment::with(['invoice.booking.customer.user'])
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        $upcomingEvents = Event::with(['booking.customer.user', 'staff.role'])
            ->whereDate('start_date', '>=', Carbon::now($tz)->toDateString())
            ->whereNotIn('status', [Event::STATUS_CANCELLED, Event::STATUS_COMPLETED])
            ->orderBy('start_date')
            ->limit(6)
            ->get();

        $recentAuditLogs = AuditLog::with('user.role')
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        $recentCustomers = User::with('role')
            ->whereHas('role', fn ($q) => $q->where('slug', Role::CUSTOMER))
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        return compact(
            'stats',
            'charts',
            'recentBookings',
            'recentPayments',
            'upcomingEvents',
            'recentAuditLogs',
            'recentCustomers'
        );
    }

    public function forAdmin(array $period): array
    {
        $tz            = (string) config('app.timezone', 'Asia/Jakarta');
        $today         = Carbon::now($tz)->toDateString();
        $soonLimit     = Carbon::now($tz)->addDays(30)->toDateString();
        $bookingsQuery = $this->periodService->applyDatetimeRange(Booking::query(), 'created_at', $period);
        $eventsQuery   = $this->periodService->applyDateRange(Event::query(), 'start_date', $period);
        $financial     = $this->financialService->summarize($period);
        $revenueSeries = $this->financialService->revenueSeries($period);

        $eventsList  = (clone $eventsQuery)->with('checklistItems:id,event_id,status')->get();
        $avgProgress = $this->calculateAverageChecklistProgress($eventsList);

        $stats = [
            'total_customers'       => User::whereHas('role', fn ($q) => $q->where('slug', Role::CUSTOMER))->count(),
            'total_bookings'        => (clone $bookingsQuery)->count(),
            'pending_bookings'      => (clone $bookingsQuery)->where('status', Booking::STATUS_PENDING)->count(),
            'confirmed_bookings'    => (clone $bookingsQuery)->where('status', Booking::STATUS_CONFIRMED)->count(),
            'active_events'         => (clone $eventsQuery)->whereIn('status', [Event::STATUS_PLANNING, Event::STATUS_PREPARATION, Event::STATUS_READY, Event::STATUS_ONGOING])->count(),
            'upcoming_events_soon'  => Event::whereNotIn('status', [Event::STATUS_CANCELLED, Event::STATUS_COMPLETED])
                ->whereDate('start_date', '>=', $today)
                ->whereDate('start_date', '<=', $soonLimit)
                ->count(),
            'verified_revenue'      => $financial['verified_revenue'],
            'pending_payments'      => $financial['pending_payment_count'],
            'unpaid_invoices_count' => $financial['unpaid_invoices_count'] + $financial['partial_invoices_count'],
            'active_vendors'        => Vendor::active()->count(),
            'active_packages'       => Package::active()->count(),
            'avg_event_progress'    => $avgProgress,
        ];

        $bookingsList = (clone $bookingsQuery)->get(['id', 'status', 'created_at']);

        $charts = [
            'booking_trend'   => $this->buildMonthlyCountSeries($bookingsList->pluck('created_at'), $tz),
            'revenue_monthly' => $revenueSeries['monthly'],
            'event_status'    => $this->buildEventStatusSeries($eventsList),
        ];

        $recentBookings = Booking::with(['customer.user', 'package'])
            ->when(! empty($period['start']) || ! empty($period['end']), fn ($q) => $this->periodService->applyDatetimeRange($q, 'created_at', $period))
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        $pendingPaymentsList = Payment::with(['invoice.booking.customer.user'])
            ->where('status', Payment::STATUS_PENDING)
            ->orderBy('payment_date')
            ->limit(6)
            ->get();

        $upcomingEvents = Event::with(['booking.customer.user', 'staff.role'])
            ->whereDate('start_date', '>=', $today)
            ->whereNotIn('status', [Event::STATUS_CANCELLED, Event::STATUS_COMPLETED])
            ->orderBy('start_date')
            ->limit(6)
            ->get();

        $recentActivities = AuditLog::with('user')
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        return compact(
            'stats',
            'charts',
            'recentBookings',
            'pendingPaymentsList',
            'upcomingEvents',
            'recentActivities'
        );
    }

    /**
     * Build Wedding Planner analytics strictly bounded to assigned events, with zero financial exposure.
     */
    public function forWeddingPlanner(User $planner, array $period): array
    {
        $tz    = (string) config('app.timezone', 'Asia/Jakarta');
        $now   = Carbon::now($tz);
        $today = $now->toDateString();

        $eventsQuery = Event::query()
            ->whereHas('staff', fn (Builder $q) => $q->where('users.id', $planner->id));

        $this->periodService->applyDateRange($eventsQuery, 'start_date', $period);

        $assignedEvents = $eventsQuery
            ->with(['booking.package', 'checklistItems', 'timelines', 'rundowns.items'])
            ->orderBy('start_date')
            ->get();

        $eventIds = $assignedEvents->pluck('id');

        $allChecklists = ChecklistItem::whereIn('event_id', $eventIds)->get();
        $completedChecklistCount = $allChecklists->where('status', ChecklistItem::STATUS_COMPLETED)->count();
        $pendingChecklistCount   = $allChecklists->where('status', '!=', ChecklistItem::STATUS_COMPLETED)->count();

        $upcomingDeadlines = ChecklistItem::with('event')
            ->whereIn('event_id', $eventIds)
            ->where('status', '!=', ChecklistItem::STATUS_COMPLETED)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', $today)
            ->whereDate('due_date', '<=', $now->addDays(7)->toDateString())
            ->orderBy('due_date')
            ->limit(6)
            ->get();

        $overdueChecklistCount = ChecklistItem::whereIn('event_id', $eventIds)
            ->where('status', '!=', ChecklistItem::STATUS_COMPLETED)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today)
            ->count();

        $overdueTimelineCount = Timeline::whereIn('event_id', $eventIds)
            ->where('status', '!=', Timeline::STATUS_COMPLETED)
            ->where('start_at', '<', $now->toDateTimeString())
            ->count();

        $plannerStats = [
            'total_events'        => $assignedEvents->count(),
            'preparation_events'  => $assignedEvents->where('status', Event::STATUS_PREPARATION)->count(),
            'ready_events'        => $assignedEvents->where('status', Event::STATUS_READY)->count(),
            'upcoming_events'     => $assignedEvents->whereIn('status', [Event::STATUS_PLANNING, Event::STATUS_PREPARATION, Event::STATUS_READY])
                ->filter(fn (Event $e) => $e->start_date && $e->start_date->toDateString() >= $today)
                ->count(),
            'ongoing_events'      => $assignedEvents->where('status', Event::STATUS_ONGOING)->count(),
            'completed_events'    => $assignedEvents->where('status', Event::STATUS_COMPLETED)->count(),
            'checklist_completed' => $completedChecklistCount,
            'checklist_pending'   => $pendingChecklistCount,
            'upcoming_deadlines'  => $upcomingDeadlines->count(),
            'overdue_tasks'       => $overdueChecklistCount + $overdueTimelineCount,
        ];

        $progressPerEvent = $assignedEvents->take(8)->map(function (Event $ev): array {
            $total     = $ev->checklistItems->count();
            $completed = $ev->checklistItems->where('status', ChecklistItem::STATUS_COMPLETED)->count();
            $pct       = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

            return [
                'label' => $ev->event_name,
                'value' => $pct,
                'meta'  => "{$completed}/{$total}",
            ];
        })->values()->all();

        $charts = [
            'event_progress'   => $progressPerEvent,
            'checklist_status' => [
                ['label' => 'Pending', 'value' => $allChecklists->where('status', ChecklistItem::STATUS_PENDING)->count(), 'color' => '#D97706'],
                ['label' => 'In Progress', 'value' => $allChecklists->where('status', ChecklistItem::STATUS_IN_PROGRESS)->count(), 'color' => '#C9A84C'],
                ['label' => 'Blocked', 'value' => $allChecklists->where('status', ChecklistItem::STATUS_BLOCKED)->count(), 'color' => '#DC2626'],
                ['label' => 'Completed', 'value' => $completedChecklistCount, 'color' => '#15803D'],
            ],
            'event_schedule'   => $this->buildMonthlyCountSeries($assignedEvents->pluck('start_date'), $tz),
        ];

        $nextTimelines = Timeline::with('event')
            ->whereIn('event_id', $eventIds)
            ->where('status', Timeline::STATUS_SCHEDULED)
            ->orderBy('start_at')
            ->limit(6)
            ->get();

        $nearestEvent = $assignedEvents
            ->whereNotIn('status', [Event::STATUS_COMPLETED, Event::STATUS_CANCELLED])
            ->first();

        $nearestRundown = $nearestEvent
            ? Rundown::with('items')->where('event_id', $nearestEvent->id)->orderByDesc('id')->first()
            : null;

        $notifications = $planner->notifications()->latest()->limit(6)->get();

        return compact(
            'assignedEvents',
            'plannerStats',
            'charts',
            'upcomingDeadlines',
            'nextTimelines',
            'nearestEvent',
            'nearestRundown',
            'notifications'
        );
    }

    /**
     * Build strictly customer-scoped dashboard without leaking other customers' stats or internal ops notes.
     */
    public function forCustomer(User $customerUser, array $period): array
    {
        $customerId = $customerUser->customer?->id;

        $baseBookingQuery = Booking::when(
            $customerId !== null,
            fn ($q) => $q->where('customer_id', $customerId),
            fn ($q) => $q->whereRaw('1 = 0')
        );
        $this->periodService->applyDatetimeRange($baseBookingQuery, 'created_at', $period);

        $allCustomerInvoices = Invoice::with(['payments', 'booking'])
            ->when(
                $customerId !== null,
                fn ($q) => $q->whereHas('booking', fn ($bq) => $bq->where('customer_id', $customerId)),
                fn ($q) => $q->whereRaw('1 = 0')
            )
            ->get();

        $activeInvoices = $allCustomerInvoices->where('status', '!=', Invoice::STATUS_CANCELLED);
        $totalBilledCents = $activeInvoices->sum(fn (Invoice $inv) => Invoice::toCents($inv->total_amount));
        $totalPaidCents   = $activeInvoices->sum(fn (Invoice $inv) => $inv->verifiedPaidCents());
        $remainingCents   = $activeInvoices->sum(fn (Invoice $inv) => $inv->remainingCents());

        $paidInvCount    = $activeInvoices->filter(fn (Invoice $inv) => $inv->status === Invoice::STATUS_PAID || $inv->remainingCents() === 0)->count();
        $partialInvCount = $activeInvoices->filter(fn (Invoice $inv) => $inv->status !== Invoice::STATUS_PAID && $inv->verifiedPaidCents() > 0 && $inv->remainingCents() > 0)->count();
        $unpaidInvCount  = $activeInvoices->filter(fn (Invoice $inv) => $inv->verifiedPaidCents() === 0)->count();

        $stats = [
            'total'             => (clone $baseBookingQuery)->count(),
            'pending'           => (clone $baseBookingQuery)->where('status', Booking::STATUS_PENDING)->count(),
            'confirmed'         => (clone $baseBookingQuery)->where('status', Booking::STATUS_CONFIRMED)->count(),
            'rejected'          => (clone $baseBookingQuery)->where('status', Booking::STATUS_REJECTED)->count(),
            'cancelled'         => (clone $baseBookingQuery)->where('status', Booking::STATUS_CANCELLED)->count(),
            'total_invoices'    => $activeInvoices->count(),
            'unpaid_invoices'   => $unpaidInvCount,
            'partial_invoices'  => $partialInvCount,
            'paid_invoices'     => $paidInvCount,
            'total_paid'        => Invoice::fromCents($totalPaidCents),
            'remaining_balance' => Invoice::fromCents($remainingCents),
        ];

        $recentBookings = (clone $baseBookingQuery)
            ->with(['package', 'invoice', 'event'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $recentInvoices = Invoice::with(['booking', 'payments'])
            ->when(
                $customerId !== null,
                fn ($q) => $q->whereHas('booking', fn ($bq) => $bq->where('customer_id', $customerId)),
                fn ($q) => $q->whereRaw('1 = 0')
            )
            ->orderByDesc('issued_at')
            ->limit(5)
            ->get();

        $recentPayments = Payment::with(['invoice'])
            ->when(
                $customerId !== null,
                fn ($q) => $q->whereHas('invoice.booking', fn ($bq) => $bq->where('customer_id', $customerId)),
                fn ($q) => $q->whereRaw('1 = 0')
            )
            ->orderByDesc('payment_date')
            ->limit(5)
            ->get();

        $events = Event::with([
            'booking.package',
            'eventStaff' => fn ($q) => $q->whereHas('staff.role', fn ($rq) => $rq->where('slug', Role::WEDDING_PLANNER))->with('staff'),
            'checklistItems' => fn ($q) => $q->where('is_customer_visible', true),
            'timelines' => fn ($q) => $q->where('is_customer_visible', true)->orderBy('start_at'),
            'rundowns' => fn ($q) => $q->where('status', Rundown::STATUS_APPROVED)->with('items'),
        ])
            ->when(
                $customerId !== null,
                fn ($q) => $q->whereHas('booking', fn ($bq) => $bq->where('customer_id', $customerId)),
                fn ($q) => $q->whereRaw('1 = 0')
            )
            ->orderBy('start_date')
            ->get();

        $notifications = $customerUser->notifications()->latest()->limit(6)->get();

        return compact(
            'stats',
            'recentBookings',
            'recentInvoices',
            'recentPayments',
            'events',
            'notifications'
        );
    }

    protected function buildMonthlyCountSeries(iterable $dates, string $tz): array
    {
        $buckets = [];
        foreach ($dates as $raw) {
            if (! $raw) {
                continue;
            }
            $dt  = Carbon::parse($raw)->timezone($tz);
            $key = $dt->format('Y-m');
            $buckets[$key] = ($buckets[$key] ?? 0) + 1;
        }
        ksort($buckets);

        $series = [];
        foreach ($buckets as $key => $count) {
            $series[] = [
                'key'   => $key,
                'label' => Carbon::createFromFormat('Y-m', $key, $tz)->translatedFormat('M Y'),
                'value' => $count,
            ];
        }

        return $series;
    }

    protected function buildEventStatusSeries($events): array
    {
        return [
            ['label' => 'Planning', 'value' => $events->where('status', Event::STATUS_PLANNING)->count(), 'color' => '#C9A84C'],
            ['label' => 'Preparation', 'value' => $events->where('status', Event::STATUS_PREPARATION)->count(), 'color' => '#D97706'],
            ['label' => 'Ready', 'value' => $events->where('status', Event::STATUS_READY)->count(), 'color' => '#0284C7'],
            ['label' => 'Ongoing', 'value' => $events->where('status', Event::STATUS_ONGOING)->count(), 'color' => '#7C3AED'],
            ['label' => 'Completed', 'value' => $events->where('status', Event::STATUS_COMPLETED)->count(), 'color' => '#15803D'],
            ['label' => 'Cancelled', 'value' => $events->where('status', Event::STATUS_CANCELLED)->count(), 'color' => '#6B7280'],
        ];
    }

    protected function buildEventProgressBuckets($events): array
    {
        $b0 = 0;
        $b1 = 0;
        $b2 = 0;
        $b3 = 0;

        foreach ($events as $event) {
            $total     = $event->checklistItems->count();
            $completed = $event->checklistItems->where('status', ChecklistItem::STATUS_COMPLETED)->count();
            $pct       = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

            if ($pct <= 25) {
                $b0++;
            } elseif ($pct <= 50) {
                $b1++;
            } elseif ($pct <= 75) {
                $b2++;
            } else {
                $b3++;
            }
        }

        return [
            ['label' => '0–25%', 'value' => $b0],
            ['label' => '26–50%', 'value' => $b1],
            ['label' => '51–75%', 'value' => $b2],
            ['label' => '76–100%', 'value' => $b3],
        ];
    }

    protected function calculateAverageChecklistProgress($events): float
    {
        if ($events->isEmpty()) {
            return 0.0;
        }

        $sumPct = 0.0;
        foreach ($events as $event) {
            $total     = $event->checklistItems->count();
            $completed = $event->checklistItems->where('status', ChecklistItem::STATUS_COMPLETED)->count();
            $sumPct   += PeriodFilterService::safePercent($completed, $total);
        }

        return round($sumPct / $events->count(), 1);
    }
}

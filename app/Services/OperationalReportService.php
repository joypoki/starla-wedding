<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\BookingStatusHistory;
use App\Models\ChecklistItem;
use App\Models\Customer;
use App\Models\Event;
use App\Models\EventActivityLog;
use App\Models\EventVendor;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Portfolio;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class OperationalReportService
{
    public function __construct(
        protected PeriodFilterService $periodService
    ) {}

    public function bookingReport(array $period, array $filters = []): array
    {
        $tz        = (string) config('app.timezone', 'Asia/Jakarta');
        $dateBasis = ($filters['date_basis'] ?? 'created_at') === 'event_date' ? 'event_date' : 'created_at';

        $baseQuery = Booking::with(['customer.user', 'package', 'invoice', 'reviewer']);

        if ($dateBasis === 'event_date') {
            $this->periodService->applyDateRange($baseQuery, 'event_date', $period);
        } else {
            $this->periodService->applyDatetimeRange($baseQuery, 'created_at', $period);
        }

        if (! empty($filters['status']) && in_array($filters['status'], Booking::statuses(), true)) {
            $baseQuery->where('status', $filters['status']);
        }

        if (! empty($filters['package_id']) && is_numeric($filters['package_id'])) {
            $baseQuery->where('package_id', (int) $filters['package_id']);
        }

        if (! empty($filters['customer_id']) && is_numeric($filters['customer_id'])) {
            $baseQuery->where('customer_id', (int) $filters['customer_id']);
        }

        $allMatching = (clone $baseQuery)->get();

        $total     = $allMatching->count();
        $pending   = $allMatching->where('status', Booking::STATUS_PENDING)->count();
        $confirmed = $allMatching->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_IN_PROGRESS, Booking::STATUS_COMPLETED])->count();
        $rejected  = $allMatching->where('status', Booking::STATUS_REJECTED)->count();
        $cancelled = $allMatching->where('status', Booking::STATUS_CANCELLED)->count();

        // Successful bookings exclude cancelled and rejected bookings.
        $decidedCount        = $confirmed + $rejected;
        $approvalRateDecided = PeriodFilterService::safePercent($confirmed, $decidedCount);
        $approvalRateTotal   = PeriodFilterService::safePercent($confirmed, $total);

        $confirmedSnapshotCents = $allMatching
            ->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_IN_PROGRESS, Booking::STATUS_COMPLETED])
            ->sum(fn (Booking $b) => Invoice::toCents($b->package_price_snapshot ?? $b->total_amount));

        $byPackage = $allMatching
            ->groupBy(fn (Booking $b) => $b->package_name_snapshot ?: ($b->package?->name ?? 'Tanpa Paket'))
            ->map(fn ($group, $name) => [
                'label' => $name,
                'value' => $group->count(),
            ])
            ->sortByDesc('value')
            ->values()
            ->take(8)
            ->all();

        $byMonthBuckets = [];
        $byYearBuckets  = [];
        foreach ($allMatching as $booking) {
            $refDate = $dateBasis === 'event_date' ? $booking->event_date : $booking->created_at;
            if (! $refDate) {
                continue;
            }
            $dt = Carbon::parse($refDate)->timezone($tz);
            $mk = $dt->format('Y-m');
            $yk = $dt->format('Y');
            $byMonthBuckets[$mk] = ($byMonthBuckets[$mk] ?? 0) + 1;
            $byYearBuckets[$yk]  = ($byYearBuckets[$yk] ?? 0) + 1;
        }
        ksort($byMonthBuckets);
        ksort($byYearBuckets);

        $byMonth = collect($byMonthBuckets)->map(fn ($cnt, $k) => [
            'key'   => $k,
            'label' => Carbon::createFromFormat('Y-m', $k, $tz)->translatedFormat('M Y'),
            'value' => $cnt,
        ])->values()->all();

        $byYear = collect($byYearBuckets)->map(fn ($cnt, $k) => [
            'key'   => $k,
            'label' => $k,
            'value' => $cnt,
        ])->values()->all();

        $stats = [
            'total'                   => $total,
            'pending'                 => $pending,
            'confirmed'               => $confirmed,
            'rejected'                => $rejected,
            'cancelled'               => $cancelled,
            'approval_rate_decided'   => $approvalRateDecided,
            'approval_rate_total'     => $approvalRateTotal,
            'confirmed_snapshot_total' => Invoice::fromCents($confirmedSnapshotCents),
        ];

        $charts = [
            'trend'       => $byMonth,
            'status'      => [
                ['label' => 'Pending', 'value' => $pending, 'color' => '#D97706'],
                ['label' => 'Confirmed', 'value' => $confirmed, 'color' => '#15803D'],
                ['label' => 'Rejected', 'value' => $rejected, 'color' => '#DC2626'],
                ['label' => 'Cancelled', 'value' => $cancelled, 'color' => '#6B7280'],
            ],
            'by_package' => $byPackage,
        ];

        $query = (clone $baseQuery)->orderByDesc($dateBasis)->orderByDesc('id');

        $packages  = Package::orderBy('name')->get(['id', 'name']);
        $customers = Customer::with('user:id,name')->get()->sortBy(fn ($c) => $c->user?->name ?? '');

        return compact('stats', 'charts', 'byMonth', 'byYear', 'query', 'packages', 'customers', 'dateBasis');
    }

    /**
     * Build event & checklist progress report strictly calculating progress from checklist_items.
     */
    public function eventReport(User $actor, array $period, array $filters = []): array
    {
        $tz        = (string) config('app.timezone', 'Asia/Jakarta');
        $isPlanner = $actor->isWeddingPlanner();

        $baseQuery = Event::with([
            'booking.customer.user',
            'eventStaff.staff.role',
            'eventVendors.vendor',
            'checklistItems:id,event_id,status',
            'timelines:id,event_id,status',
        ]);

        if ($isPlanner) {
            $baseQuery->whereHas('staff', fn (Builder $q) => $q->where('users.id', $actor->id));
        }

        $this->periodService->applyDateRange($baseQuery, 'start_date', $period);

        if (! empty($filters['status']) && in_array($filters['status'], Event::statuses(), true)) {
            $baseQuery->where('status', $filters['status']);
        }

        $events = (clone $baseQuery)->orderBy('start_date')->get();

        $rows = $events->map(function (Event $event): array {
            $totalChecklist     = $event->checklistItems->count();
            $completedChecklist = $event->checklistItems->where('status', ChecklistItem::STATUS_COMPLETED)->count();
            $pendingChecklist   = $totalChecklist - $completedChecklist;
            $actualProgress     = $totalChecklist > 0
                ? (int) round(($completedChecklist / $totalChecklist) * 100)
                : 0;

            $planners = $event->eventStaff
                ->filter(fn ($es) => $es->staff?->role?->slug === Role::WEDDING_PLANNER)
                ->map(fn ($es) => $es->staff?->name)
                ->filter()
                ->values()
                ->implode(', ');

            $vendors = $event->eventVendors
                ->map(fn ($ev) => $ev->displayVendorName())
                ->filter()
                ->values()
                ->implode(', ');

            return [
                'event'               => $event,
                'planners'            => $planners ?: '—',
                'vendors'             => $vendors ?: '—',
                'vendor_count'        => $event->eventVendors->count(),
                'timeline_count'      => $event->timelines->count(),
                'total_checklist'     => $totalChecklist,
                'completed_checklist' => $completedChecklist,
                'pending_checklist'   => $pendingChecklist,
                'actual_progress'     => $actualProgress,
            ];
        });

        $avgProgress = $rows->isNotEmpty()
            ? round($rows->avg('actual_progress'), 1)
            : 0.0;

        $totalChecklistAll     = $rows->sum('total_checklist');
        $completedChecklistAll = $rows->sum('completed_checklist');

        $stats = [
            'total'               => $events->count(),
            'planning'            => $events->where('status', Event::STATUS_PLANNING)->count(),
            'preparation'         => $events->where('status', Event::STATUS_PREPARATION)->count(),
            'ready'               => $events->where('status', Event::STATUS_READY)->count(),
            'ongoing'             => $events->where('status', Event::STATUS_ONGOING)->count(),
            'completed'           => $events->where('status', Event::STATUS_COMPLETED)->count(),
            'cancelled'           => $events->where('status', Event::STATUS_CANCELLED)->count(),
            'avg_progress'        => $avgProgress,
            'total_checklist'     => $totalChecklistAll,
            'completed_checklist' => $completedChecklistAll,
            'pending_checklist'   => max(0, $totalChecklistAll - $completedChecklistAll),
        ];

        $dateBuckets = [];
        foreach ($events as $event) {
            if (! $event->start_date) {
                continue;
            }
            $mk = Carbon::parse($event->start_date)->timezone($tz)->format('Y-m');
            $dateBuckets[$mk] = ($dateBuckets[$mk] ?? 0) + 1;
        }
        ksort($dateBuckets);

        $charts = [
            'status' => [
                ['label' => 'Planning', 'value' => $stats['planning'], 'color' => '#C9A84C'],
                ['label' => 'Preparation', 'value' => $stats['preparation'], 'color' => '#D97706'],
                ['label' => 'Ready', 'value' => $stats['ready'], 'color' => '#0284C7'],
                ['label' => 'Ongoing', 'value' => $stats['ongoing'], 'color' => '#7C3AED'],
                ['label' => 'Completed', 'value' => $stats['completed'], 'color' => '#15803D'],
                ['label' => 'Cancelled', 'value' => $stats['cancelled'], 'color' => '#6B7280'],
            ],
            'trend' => collect($dateBuckets)->map(fn ($cnt, $k) => [
                'key'   => $k,
                'label' => Carbon::createFromFormat('Y-m', $k, $tz)->translatedFormat('M Y'),
                'value' => $cnt,
            ])->values()->all(),
            'progress' => $rows->take(10)->map(fn ($r) => [
                'label' => $r['event']->event_name,
                'value' => $r['actual_progress'],
                'meta'  => "{$r['completed_checklist']}/{$r['total_checklist']}",
            ])->values()->all(),
            'checklist_completion' => [
                ['label' => 'Checklist Selesai', 'value' => $completedChecklistAll, 'color' => '#15803D'],
                ['label' => 'Checklist Belum Selesai', 'value' => max(0, $totalChecklistAll - $completedChecklistAll), 'color' => '#D97706'],
            ],
        ];

        return compact('stats', 'charts', 'rows', 'isPlanner');
    }

    public function packageAndServiceReport(array $period): array
    {
        $packages = Package::withTrashed()->withCount('services')->get();
        $services = Service::withTrashed()->get();

        $bookingsQuery = $this->periodService->applyDatetimeRange(
            Booking::query()->whereNotIn('status', [Booking::STATUS_CANCELLED, Booking::STATUS_REJECTED]),
            'created_at',
            $period
        );
        $validBookings = $bookingsQuery->get(['id', 'package_id', 'package_name_snapshot', 'package_price_snapshot', 'total_amount', 'status']);

        $packageRankings = $validBookings
            ->groupBy(fn (Booking $b) => $b->package_name_snapshot ?: 'Paket Tidak Diketahui')
            ->map(function ($group, $name): array {
                $snapshotCents = $group->sum(fn (Booking $b) => Invoice::toCents($b->package_price_snapshot ?? $b->total_amount));

                return [
                    'package_name'         => $name,
                    'booking_count'        => $group->count(),
                    'confirmed_count'      => $group->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_IN_PROGRESS, Booking::STATUS_COMPLETED])->count(),
                    'snapshot_value'       => Invoice::fromCents($snapshotCents),
                    'snapshot_value_cents' => $snapshotCents,
                ];
            })
            ->sortByDesc('booking_count')
            ->values();

        $bookingIds = $validBookings->pluck('id');
        $serviceUsage = BookingItem::whereIn('booking_id', $bookingIds)
            ->get(['id', 'service_id', 'item_name', 'quantity', 'subtotal'])
            ->groupBy('item_name')
            ->map(fn ($group, $name) => [
                'service_name'   => $name,
                'booking_count'  => $group->count(),
                'total_quantity' => $group->sum('quantity'),
            ])
            ->sortByDesc('total_quantity')
            ->values();

        $stats = [
            'total_packages'    => $packages->whereNull('deleted_at')->count(),
            'active_packages'   => $packages->whereNull('deleted_at')->where('status', Package::STATUS_ACTIVE)->count(),
            'draft_packages'    => $packages->whereNull('deleted_at')->where('status', Package::STATUS_DRAFT)->count(),
            'inactive_packages' => $packages->whereNull('deleted_at')->where('status', Package::STATUS_INACTIVE)->count(),
            'total_services'    => $services->whereNull('deleted_at')->count(),
            'active_services'   => $services->whereNull('deleted_at')->where('is_active', true)->count(),
            'inactive_services' => $services->whereNull('deleted_at')->where('is_active', false)->count(),
        ];

        $charts = [
            'package_comparison' => $packageRankings->take(8)->map(fn ($r) => [
                'label' => $r['package_name'],
                'value' => $r['booking_count'],
            ])->all(),
            'top_services' => $serviceUsage->take(8)->map(fn ($r) => [
                'label' => $r['service_name'],
                'value' => $r['total_quantity'],
            ])->all(),
        ];

        return compact('stats', 'charts', 'packageRankings', 'serviceUsage');
    }

    public function vendorAndPortfolioReport(array $period): array
    {
        $allVendors = Vendor::withTrashed()->get();
        $activeVendorsOnly = $allVendors->whereNull('deleted_at');

        $eventVendorsQuery = EventVendor::with(['vendor', 'event']);
        if (! empty($period['start']) || ! empty($period['end'])) {
            $eventVendorsQuery->whereHas('event', fn (Builder $q) => $this->periodService->applyDateRange($q, 'start_date', $period));
        }
        $eventVendors = $eventVendorsQuery->get();

        $vendorUsage = $eventVendors
            ->groupBy('vendor_id')
            ->map(function ($group): array {
                /** @var EventVendor $first */
                $first  = $group->first();
                $vendor = $first->vendor;

                return [
                    'vendor_id'    => $first->vendor_id,
                    'vendor_name'  => $first->displayVendorName(),
                    'category'     => $first->displayVendorCategory() ?: 'Lainnya',
                    'is_deleted'   => $vendor?->trashed() ?? true,
                    'status'       => $vendor && ! $vendor->trashed() ? $vendor->status : 'deleted',
                    'usage_count'  => $group->count(),
                ];
            })
            ->sortByDesc('usage_count')
            ->values();

        $categoryUsage = $eventVendors
            ->groupBy(fn (EventVendor $ev) => $ev->displayVendorCategory() ?: 'Tanpa Kategori')
            ->map(fn ($group, $cat) => [
                'label' => $cat,
                'value' => $group->count(),
            ])
            ->sortByDesc('value')
            ->values()
            ->all();

        $portfolios = Portfolio::all();

        $stats = [
            'total_vendors'        => $activeVendorsOnly->count(),
            'active_vendors'       => $activeVendorsOnly->where('status', Vendor::STATUS_ACTIVE)->count(),
            'inactive_vendors'     => $activeVendorsOnly->where('status', Vendor::STATUS_INACTIVE)->count(),
            'soft_deleted_vendors' => $allVendors->whereNotNull('deleted_at')->count(),
            'vendors_used_count'   => $vendorUsage->count(),
            'total_portfolios'     => $portfolios->count(),
            'draft_portfolios'     => $portfolios->where('status', Portfolio::STATUS_DRAFT)->count(),
            'published_portfolios' => $portfolios->where('status', Portfolio::STATUS_PUBLISHED)->count(),
            'active_portfolios'    => $portfolios->where('is_active', true)->count(),
            'inactive_portfolios'  => $portfolios->where('is_active', false)->count(),
        ];

        $charts = [
            'top_vendors' => $vendorUsage->take(8)->map(fn ($r) => [
                'label' => $r['vendor_name'],
                'value' => $r['usage_count'],
            ])->all(),
            'top_categories' => array_slice($categoryUsage, 0, 8),
        ];

        return compact('stats', 'charts', 'vendorUsage', 'categoryUsage');
    }

    /**
     * Activity logs report strictly enforcing Wedding Planner event isolation.
     */
    public function activityReport(User $actor, array $period, array $filters = []): array
    {
        $isPlanner = $actor->isWeddingPlanner();
        $userId    = ! empty($filters['user_id']) && is_numeric($filters['user_id']) ? (int) $filters['user_id'] : null;
        $roleId    = ! empty($filters['role_id']) && is_numeric($filters['role_id']) ? (int) $filters['role_id'] : null;
        $module    = ! empty($filters['module']) ? trim((string) $filters['module']) : null;

        $entries = collect();

        if ($isPlanner) {
            $eventLogsQuery = EventActivityLog::with(['actor.role', 'event'])
                ->whereHas('event.staff', fn (Builder $q) => $q->where('users.id', $actor->id));

            $this->periodService->applyDatetimeRange($eventLogsQuery, 'created_at', $period);

            if ($userId !== null) {
                $eventLogsQuery->where('user_id', $userId);
            }
            if ($roleId !== null) {
                $eventLogsQuery->whereHas('actor', fn (Builder $q) => $q->where('role_id', $roleId));
            }
            if ($module !== null && $module !== '' && $module !== 'events') {
                // Planners only view event activity logs.
                $eventLogsQuery->where('action', $module);
            }

            $entries = $eventLogsQuery->orderByDesc('created_at')->limit(150)->get()->map(fn ($log) => [
                'timestamp'   => $log->created_at,
                'actor'       => $log->actor?->name ?? 'Sistem',
                'role'        => $log->actor?->role?->name ?? '—',
                'source'      => 'Event Activity',
                'entity_type' => $log->event?->event_name ?? 'Event',
                'action'      => $log->action,
                'description' => $log->description,
            ]);

            return [
                'entries'   => $entries,
                'isPlanner' => true,
                'users'     => collect(),
                'roles'     => collect(),
                'modules'   => ['events'],
            ];
        }

        // Super Admin & Admin: combine audit_logs, event_activity_logs, booking_status_histories
        if ($module === null || $module === '' || ! in_array($module, ['event_activity', 'booking_history'], true)) {
            $auditQ = AuditLog::with('user.role');
            $this->periodService->applyDatetimeRange($auditQ, 'created_at', $period);
            if ($userId !== null) {
                $auditQ->where('user_id', $userId);
            }
            if ($roleId !== null) {
                $auditQ->whereHas('user', fn (Builder $q) => $q->where('role_id', $roleId));
            }
            if ($module !== null && $module !== '') {
                $auditQ->where('module', $module);
            }

            foreach ($auditQ->orderByDesc('created_at')->limit(100)->get() as $log) {
                $entries->push([
                    'timestamp'   => $log->created_at,
                    'actor'       => $log->user?->name ?? 'Sistem',
                    'role'        => $log->user?->role?->name ?? '—',
                    'source'      => 'Audit Log',
                    'entity_type' => ucfirst($log->module),
                    'action'      => $log->action,
                    'description' => $log->description,
                ]);
            }
        }

        if ($module === null || $module === '' || $module === 'event_activity') {
            $eventLogQ = EventActivityLog::with(['actor.role', 'event']);
            $this->periodService->applyDatetimeRange($eventLogQ, 'created_at', $period);
            if ($userId !== null) {
                $eventLogQ->where('user_id', $userId);
            }
            if ($roleId !== null) {
                $eventLogQ->whereHas('actor', fn (Builder $q) => $q->where('role_id', $roleId));
            }

            foreach ($eventLogQ->orderByDesc('created_at')->limit(80)->get() as $log) {
                $entries->push([
                    'timestamp'   => $log->created_at,
                    'actor'       => $log->actor?->name ?? 'Sistem',
                    'role'        => $log->actor?->role?->name ?? '—',
                    'source'      => 'Event Activity',
                    'entity_type' => $log->event?->event_name ?? 'Event',
                    'action'      => $log->action,
                    'description' => $log->description,
                ]);
            }
        }

        if ($module === null || $module === '' || $module === 'booking_history') {
            $historyQ = BookingStatusHistory::with(['actor.role', 'booking']);
            $this->periodService->applyDatetimeRange($historyQ, 'created_at', $period);
            if ($userId !== null) {
                $historyQ->where('changed_by', $userId);
            }
            if ($roleId !== null) {
                $historyQ->whereHas('actor', fn (Builder $q) => $q->where('role_id', $roleId));
            }

            foreach ($historyQ->orderByDesc('created_at')->limit(80)->get() as $hist) {
                $entries->push([
                    'timestamp'   => $hist->created_at,
                    'actor'       => $hist->actor?->name ?? 'Sistem',
                    'role'        => $hist->actor?->role?->name ?? '—',
                    'source'      => 'Booking History',
                    'entity_type' => $hist->booking?->booking_code ?? 'Booking',
                    'action'      => ($hist->from_status ?? 'baru') . ' -> ' . $hist->to_status,
                    'description' => $hist->notes ?: 'Perubahan status booking.',
                ]);
            }
        }

        $entries = $entries->sortByDesc('timestamp')->values()->take(150);

        $users   = User::orderBy('name')->get(['id', 'name']);
        $roles   = Role::orderBy('name')->get(['id', 'name']);
        $modules = ['users', 'packages', 'services', 'bookings', 'invoices', 'payments', 'events', 'vendors', 'portfolios', 'reports', 'event_activity', 'booking_history'];

        return [
            'entries'   => $entries,
            'isPlanner' => false,
            'users'     => $users,
            'roles'     => $roles,
            'modules'   => $modules,
        ];
    }
}

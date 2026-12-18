<?php

namespace App\Http\Controllers;

use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Role;
use App\Models\User;
use App\Models\Vendor;
use App\Services\EventManagementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventController extends Controller
{
    public function __construct(
        protected EventManagementService $eventService
    ) {}

    /**
     * Display events list for Admin/Super Admin, or strictly assigned events for Wedding Planner.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Event::class);

        $actor     = $request->user();
        $search    = trim((string) $request->query('search', ''));
        $status    = $request->query('status');
        $plannerId = $request->query('planner_id');
        $dateFrom  = $request->query('date_from');
        $dateTo    = $request->query('date_to');

        $baseQuery = Event::query();

        if ($actor->isWeddingPlanner()) {
            $baseQuery->whereHas('staff', fn ($q) => $q->where('users.id', $actor->id));
        }

        $stats = [
            'total'     => (clone $baseQuery)->count(),
            'active'    => (clone $baseQuery)->whereIn('status', [Event::STATUS_PLANNING, Event::STATUS_PREPARATION, Event::STATUS_READY, Event::STATUS_ONGOING])->count(),
            'completed' => (clone $baseQuery)->where('status', Event::STATUS_COMPLETED)->count(),
            'cancelled' => (clone $baseQuery)->where('status', Event::STATUS_CANCELLED)->count(),
        ];

        $query = (clone $baseQuery)->with(['booking.customer.user', 'staff.role']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('event_name', 'like', "%{$search}%")
                  ->orWhere('venue', 'like', "%{$search}%")
                  ->orWhereHas('booking', fn ($bq) => $bq->where('booking_code', 'like', "%{$search}%"));
            });
        }

        if (in_array($status, Event::statuses(), true)) {
            $query->where('status', $status);
        }

        if (! $actor->isWeddingPlanner() && is_numeric($plannerId)) {
            $query->whereHas('staff', fn ($q) => $q->where('users.id', (int) $plannerId));
        }

        if (! empty($dateFrom)) {
            $query->whereDate('start_date', '>=', $dateFrom);
        }

        if (! empty($dateTo)) {
            $query->whereDate('start_date', '<=', $dateTo);
        }

        $events = $query->orderBy('start_date')->paginate(12)->withQueryString();

        $planners = $actor->isWeddingPlanner()
            ? collect()
            : User::whereHas('role', fn ($q) => $q->where('slug', Role::WEDDING_PLANNER))->orderBy('name')->get(['id', 'name']);

        return view('events.index', compact(
            'events',
            'stats',
            'planners',
            'search',
            'status',
            'plannerId',
            'dateFrom',
            'dateTo'
        ));
    }

    /**
     * Show eligible confirmed bookings that do not yet have an operational event.
     */
    public function create(): View
    {
        $this->authorize('create', Event::class);

        $eligibleBookings = Booking::with(['customer.user', 'package'])
            ->where('status', Booking::STATUS_CONFIRMED)
            ->doesntHave('event')
            ->orderBy('event_date')
            ->get();

        return view('events.create', compact('eligibleBookings'));
    }

    /**
     * Create an event idempotently from a confirmed booking.
     */
    public function store(StoreEventRequest $request): RedirectResponse
    {
        $this->authorize('create', Event::class);

        $booking = Booking::findOrFail($request->validated('booking_id'));

        try {
            $event = $this->eventService->createForConfirmedBooking($booking, $request->user(), $request->ip());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('events.show', $event)
            ->with('status', "Event '{$event->event_name}' berhasil dibuat.");
    }

    /**
     * Display full tabbed event operations workspace.
     */
    public function show(Request $request, Event $event): View
    {
        $this->authorize('view', $event);

        $event->load([
            'booking.customer.user',
            'booking.bookingItems',
            'eventStaff.staff.role',
            'eventVendors.vendor',
            'checklistItems.assignee',
            'timelines.assignee',
            'rundowns.items',
            'activityLogs.actor',
        ]);

        $tab = $request->query('tab', 'overview');
        $allowedTabs = ['overview', 'team', 'checklist', 'timeline', 'rundown', 'vendors', 'activity'];
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'overview';
        }

        $staffCandidates = User::with('role')
            ->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->whereIn('slug', [Role::WEDDING_PLANNER, Role::ADMIN, Role::SUPER_ADMIN]))
            ->orderBy('name')
            ->get();

        $vendorCandidates = Vendor::where('status', Vendor::STATUS_ACTIVE)
            ->orderBy('name')
            ->get();

        return view('events.show', compact(
            'event',
            'tab',
            'staffCandidates',
            'vendorCandidates'
        ));
    }

    /**
     * Update basic operational event details (Super Admin / Admin).
     */
    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $this->authorize('update', $event);

        try {
            $this->eventService->updateDetails($event, $request->user(), $request->validated(), $request->ip());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('events.show', ['event' => $event, 'tab' => 'overview'])
            ->with('status', 'Detail event berhasil diperbarui.');
    }

    /**
     * Transition event status safely (Super Admin / Admin).
     */
    public function updateStatus(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('updateStatus', $event);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(Event::statuses())],
        ]);

        try {
            $updated = $this->eventService->transitionStatus(
                $event,
                $request->user(),
                $validated['status'],
                $request->ip()
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('events.show', ['event' => $updated, 'tab' => 'overview'])
            ->with('status', "Status event diubah menjadi {$updated->statusLabel()}.");
    }

    /**
     * Idempotent creation helper directly from booking detail page.
     */
    public function generateFromBooking(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('create', Event::class);

        try {
            $event = $this->eventService->createForConfirmedBooking($booking, $request->user(), $request->ip());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('events.show', $event)
            ->with('status', "Event '{$event->event_name}' siap dikelola.");
    }
}

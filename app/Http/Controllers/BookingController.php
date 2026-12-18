<?php

namespace App\Http\Controllers;

use App\Http\Requests\Booking\UpdateBookingStatusRequest;
use App\Models\Booking;
use App\Models\Package;
use App\Services\BookingManagementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        protected BookingManagementService $bookingService
    ) {}

    /**
     * Display booking management list for Admin/Super Admin,
     * or strictly assigned bookings (read-only) for Wedding Planner.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Booking::class);

        $actor     = $request->user();
        $search    = trim((string) $request->query('search', ''));
        $status    = $request->query('status');
        $packageId = $request->query('package_id');
        $dateFrom  = $request->query('date_from');
        $dateTo    = $request->query('date_to');

        $baseQuery = Booking::query();

        if ($actor->isWeddingPlanner()) {
            $baseQuery->whereHas('event.staff', fn ($q) => $q->where('users.id', $actor->id));
        }

        $stats = [
            'total'     => (clone $baseQuery)->count(),
            'pending'   => (clone $baseQuery)->where('status', Booking::STATUS_PENDING)->count(),
            'confirmed' => (clone $baseQuery)->where('status', Booking::STATUS_CONFIRMED)->count(),
            'rejected'  => (clone $baseQuery)->where('status', Booking::STATUS_REJECTED)->count(),
            'cancelled' => (clone $baseQuery)->where('status', Booking::STATUS_CANCELLED)->count(),
        ];

        $query = (clone $baseQuery)->with(['customer.user', 'package']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                  ->orWhere('event_location', 'like', "%{$search}%")
                  ->orWhere('package_name_snapshot', 'like', "%{$search}%")
                  ->orWhereHas('customer.user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        if (in_array($status, Booking::statuses(), true)) {
            $query->where('status', $status);
        }

        if (is_numeric($packageId)) {
            $query->where('package_id', (int) $packageId);
        }

        if (! empty($dateFrom)) {
            $query->whereDate('event_date', '>=', $dateFrom);
        }

        if (! empty($dateTo)) {
            $query->whereDate('event_date', '<=', $dateTo);
        }

        $bookings = $query->orderByDesc('created_at')->paginate(15)->withQueryString();
        $packages = Package::withTrashed()->orderBy('name')->get(['id', 'name']);

        return view('bookings.index', compact(
            'bookings',
            'stats',
            'packages',
            'search',
            'status',
            'packageId',
            'dateFrom',
            'dateTo'
        ));
    }

    /**
     * Display detailed booking view for Admin/Super Admin or assigned Wedding Planner.
     */
    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);

        $booking->load([
            'customer.user',
            'package',
            'bookingItems',
            'statusHistories.actor',
            'reviewer',
        ]);

        return view('bookings.show', compact('booking'));
    }

    /**
     * Process booking status transition (approve, reject, cancel) by Admin/Super Admin.
     */
    public function updateStatus(UpdateBookingStatusRequest $request, Booking $booking): RedirectResponse
    {
        $this->authorize('updateStatus', $booking);

        $validated = $request->validated();

        try {
            $updated = $this->bookingService->transitionStatus(
                $booking,
                $request->user(),
                $validated['status'],
                $validated['reason'] ?? null,
                $request->ip()
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('bookings.show', $updated)
            ->with('status', "Status booking {$updated->booking_code} berhasil diubah menjadi {$updated->statusLabel()}.");
    }
}

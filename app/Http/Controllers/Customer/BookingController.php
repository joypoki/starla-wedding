<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\CancelBookingRequest;
use App\Http\Requests\Booking\StoreBookingRequest;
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
     * Display the authenticated customer's booking history & summary.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewOwnAny', Booking::class);

        $user       = $request->user();
        $customerId = $user->customer?->id;
        $status     = $request->query('status');

        $baseQuery = Booking::when(
            $customerId !== null,
            fn ($q) => $q->where('customer_id', $customerId),
            fn ($q) => $q->whereRaw('1 = 0')
        );

        $stats = [
            'total'     => (clone $baseQuery)->count(),
            'pending'   => (clone $baseQuery)->where('status', Booking::STATUS_PENDING)->count(),
            'confirmed' => (clone $baseQuery)->where('status', Booking::STATUS_CONFIRMED)->count(),
            'rejected'  => (clone $baseQuery)->where('status', Booking::STATUS_REJECTED)->count(),
            'cancelled' => (clone $baseQuery)->where('status', Booking::STATUS_CANCELLED)->count(),
        ];

        $listQuery = (clone $baseQuery)->with(['package', 'bookingItems']);

        if (in_array($status, Booking::statuses(), true)) {
            $listQuery->where('status', $status);
        }

        $bookings = $listQuery->orderByDesc('created_at')->paginate(10)->withQueryString();

        return view('customer.bookings.index', compact('bookings', 'stats', 'status'));
    }

    /**
     * Show the booking form for a selected active package.
     */
    public function create(Package $package): View
    {
        $this->authorize('create', Booking::class);

        if (! $package->isActive()) {
            abort(403, 'Paket wedding yang dipilih tidak tersedia untuk pemesanan.');
        }

        $package->load(['activeServices' => fn ($q) => $q->orderBy('name')]);

        return view('customer.bookings.create', compact('package'));
    }

    /**
     * Validate input and render confirmation page before final submission.
     */
    public function confirm(StoreBookingRequest $request): View
    {
        $validated = $request->validated();

        $package = Package::with(['activeServices' => fn ($q) => $q->orderBy('name')])
            ->findOrFail($validated['package_id']);

        if (! $package->isActive()) {
            abort(403, 'Paket wedding yang dipilih tidak tersedia untuk pemesanan.');
        }

        return view('customer.bookings.confirm', [
            'package' => $package,
            'input'   => $validated,
        ]);
    }

    /**
     * Persist a new booking transactionally and redirect to the success page.
     */
    public function store(StoreBookingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $booking = $this->bookingService->createBooking(
                $request->user(),
                (int) $validated['package_id'],
                $validated,
                $request->ip()
            );
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()
            ->route('customer.bookings.success', $booking)
            ->with('status', 'Pengajuan booking Anda berhasil dikirim.');
    }

    /**
     * Show booking submission success summary page.
     */
    public function success(Booking $booking): View
    {
        $this->authorize('view', $booking);

        $booking->load(['package', 'bookingItems', 'customer.user']);

        return view('customer.bookings.success', compact('booking'));
    }

    /**
     * Display detailed booking info for the owning customer.
     */
    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);

        $booking->load(['package', 'bookingItems', 'customer.user', 'statusHistories.actor']);

        return view('customer.bookings.show', compact('booking'));
    }

    /**
     * Allow customer to cancel their own pending booking.
     */
    public function cancel(CancelBookingRequest $request, Booking $booking): RedirectResponse
    {
        $this->authorize('cancel', $booking);

        try {
            $this->bookingService->cancelByCustomer(
                $booking,
                $request->user(),
                $request->validated('cancellation_reason'),
                $request->ip()
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('customer.bookings.show', $booking)
            ->with('status', 'Pengajuan booking berhasil dibatalkan.');
    }
}

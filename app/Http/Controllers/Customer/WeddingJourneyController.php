<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Role;
use App\Models\Rundown;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WeddingJourneyController extends Controller
{
    /**
     * Display authenticated customer's wedding journey overview list.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewOwnJourney', Event::class);

        $customerId = $request->user()->customer?->id;

        $events = Event::with(['booking.package', 'staff.role'])
            ->when(
                $customerId !== null,
                fn ($q) => $q->whereHas('booking', fn ($bq) => $bq->where('customer_id', $customerId)),
                fn ($q) => $q->whereRaw('1 = 0')
            )
            ->orderBy('start_date')
            ->get();

        return view('customer.journey.index', compact('events'));
    }

    /**
     * Display customer-safe Wedding Journey detail (strictly excludes internal checklists, draft rundowns, and financial notes).
     */
    public function show(Event $event): View
    {
        $this->authorize('view', $event);

        $event->load([
            'booking.package',
            'eventStaff' => fn ($q) => $q->whereHas('staff.role', fn ($rq) => $rq->where('slug', Role::WEDDING_PLANNER))->with('staff'),
            'eventVendors.vendor',
            'checklistItems' => fn ($q) => $q->where('is_customer_visible', true),
            'timelines' => fn ($q) => $q->where('is_customer_visible', true)->orderBy('start_at'),
            'rundowns' => fn ($q) => $q->where('status', Rundown::STATUS_APPROVED)->with('items'),
            'activityLogs' => fn ($q) => $q->where('is_customer_visible', true)->orderByDesc('created_at')->limit(15),
        ]);

        return view('customer.journey.show', compact('event'));
    }

    /**
     * Allow customer to print only published (approved) rundowns of their own event.
     */
    public function printRundown(Event $event, Rundown $rundown): View
    {
        $this->authorize('printRundown', [$event, $rundown]);

        $rundown->load('items');
        $event->load('booking.customer.user');

        return view('events.rundown-print', compact('event', 'rundown'));
    }
}

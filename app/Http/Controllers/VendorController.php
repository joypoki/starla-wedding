<?php

namespace App\Http\Controllers;

use App\Http\Requests\Vendor\StoreVendorRequest;
use App\Http\Requests\Vendor\UpdateVendorRequest;
use App\Models\Event;
use App\Models\Portfolio;
use App\Models\Vendor;
use App\Services\VendorManagementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorController extends Controller
{
    public function __construct(
        protected VendorManagementService $vendorService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Vendor::class);

        $actor    = $request->user();
        $search   = trim((string) $request->query('search', ''));
        $category = Vendor::normalizeCategory($request->query('category'));
        $status   = $request->query('status');

        $isPlanner = $actor->isWeddingPlanner();

        $query = Vendor::query()
            ->when($isPlanner, fn ($q) => $q->assignedToPlanner($actor))
            ->withCount([
                'portfolios',
                'eventVendors' => fn ($q) => $isPlanner
                    ? $q->whereHas('event.staff', fn ($sq) => $sq->where('users.id', $actor->id))
                    : $q,
            ])
            ->search($search);

        if ($category !== null) {
            $query->where('category', $category);
        }

        if (in_array($status, Vendor::statuses(), true)) {
            $query->where('status', $status);
        }

        $vendors    = $query->orderBy('name')->paginate(12)->withQueryString();
        $categories = Vendor::availableCategories();

        $stats = $isPlanner
            ? [
                'total_vendors'        => Vendor::assignedToPlanner($actor)->count(),
                'active_vendors'       => Vendor::assignedToPlanner($actor)->where('status', Vendor::STATUS_ACTIVE)->count(),
                'inactive_vendors'     => Vendor::assignedToPlanner($actor)->where('status', Vendor::STATUS_INACTIVE)->count(),
                'total_portfolios'     => null,
                'published_portfolios' => null,
                'draft_portfolios'     => null,
                'used_in_active_event' => Vendor::whereHas('eventVendors.event', function ($q) use ($actor) {
                    $q->whereIn('status', [Event::STATUS_PLANNING, Event::STATUS_PREPARATION, Event::STATUS_READY, Event::STATUS_ONGOING])
                      ->whereHas('staff', fn ($sq) => $sq->where('users.id', $actor->id));
                })->count(),
            ]
            : [
                'total_vendors'        => Vendor::count(),
                'active_vendors'       => Vendor::where('status', Vendor::STATUS_ACTIVE)->count(),
                'inactive_vendors'     => Vendor::where('status', Vendor::STATUS_INACTIVE)->count(),
                'total_portfolios'     => Portfolio::count(),
                'published_portfolios' => Portfolio::where('status', Portfolio::STATUS_PUBLISHED)->where('is_active', true)->count(),
                'draft_portfolios'     => Portfolio::where('status', Portfolio::STATUS_DRAFT)->count(),
                'used_in_active_event' => Vendor::whereHas('eventVendors.event', fn ($q) => $q->whereIn('status', [
                    Event::STATUS_PLANNING,
                    Event::STATUS_PREPARATION,
                    Event::STATUS_READY,
                    Event::STATUS_ONGOING,
                ]))->count(),
            ];

        return view('vendors.index', compact(
            'vendors',
            'categories',
            'stats',
            'search',
            'category',
            'status',
            'isPlanner'
        ));
    }

    public function create(): View
    {
        $this->authorize('create', Vendor::class);

        $categories = Vendor::availableCategories();

        return view('vendors.create', compact('categories'));
    }

    public function store(StoreVendorRequest $request): RedirectResponse
    {
        $this->authorize('create', Vendor::class);

        try {
            $vendor = $this->vendorService->create(
                $request->validated(),
                $request->file('image'),
                $request->user(),
                $request->ip()
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['image' => $e->getMessage()]);
        }

        return redirect()
            ->route('vendors.show', $vendor)
            ->with('status', "Vendor '{$vendor->name}' berhasil ditambahkan.");
    }

    public function show(Request $request, Vendor $vendor): View
    {
        $this->authorize('view', $vendor);

        $actor     = $request->user();
        $isPlanner = $actor->isWeddingPlanner();

        if ($isPlanner) {
            $vendor->load([
                'publishedPortfolios',
                'eventVendors' => fn ($q) => $q
                    ->whereHas('event.staff', fn ($sq) => $sq->where('users.id', $actor->id))
                    ->with('event'),
            ]);
        } else {
            $vendor->load([
                'portfolios',
                'eventVendors.event.booking',
            ]);
        }

        return view('vendors.show', compact('vendor', 'isPlanner'));
    }

    public function edit(Vendor $vendor): View
    {
        $this->authorize('update', $vendor);

        $categories = Vendor::availableCategories();

        return view('vendors.edit', compact('vendor', 'categories'));
    }

    public function update(UpdateVendorRequest $request, Vendor $vendor): RedirectResponse
    {
        $this->authorize('update', $vendor);

        try {
            $updated = $this->vendorService->update(
                $vendor,
                $request->validated(),
                $request->file('image'),
                $request->boolean('remove_image'),
                $request->user(),
                $request->ip()
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['image' => $e->getMessage()]);
        }

        return redirect()
            ->route('vendors.show', $updated)
            ->with('status', "Data vendor '{$updated->name}' berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, Vendor $vendor): RedirectResponse
    {
        $this->authorize('toggleStatus', $vendor);

        $updated = $this->vendorService->toggleStatus($vendor, $request->user(), $request->ip());
        $label   = $updated->isActive() ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('status', "Vendor '{$updated->name}' berhasil {$label}.");
    }

    public function destroy(Request $request, Vendor $vendor): RedirectResponse
    {
        $this->authorize('delete', $vendor);

        $name = $vendor->name;
        $this->vendorService->delete($vendor, $request->user(), $request->ip());

        return redirect()
            ->route('vendors.index')
            ->with('status', "Vendor '{$name}' berhasil dihapus (histori event tetap terjaga).");
    }
}

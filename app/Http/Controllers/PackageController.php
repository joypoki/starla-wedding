<?php

namespace App\Http\Controllers;

use App\Http\Requests\Package\StorePackageRequest;
use App\Http\Requests\Package\UpdatePackageRequest;
use App\Models\Package;
use App\Models\Service;
use App\Services\PackageManagementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function __construct(
        protected PackageManagementService $packageService
    ) {}

    /**
     * Display a listing of wedding packages (Super Admin, Admin, Wedding Planner).
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Package::class);

        $search   = trim((string) $request->query('search', ''));
        $status   = $request->query('status');
        $minPrice = $request->query('min_price');
        $maxPrice = $request->query('max_price');

        $query = Package::with(['services' => fn ($q) => $q->orderBy('name')])
            ->withCount('services')
            ->search($search);

        if (in_array($status, Package::statuses(), true)) {
            $query->where('status', $status);
        }

        if (is_numeric($minPrice) && (float) $minPrice >= 0) {
            $query->where('price', '>=', $minPrice);
        }

        if (is_numeric($maxPrice) && (float) $maxPrice >= 0) {
            $query->where('price', '<=', $maxPrice);
        }

        $packages = $query->orderByDesc('created_at')->paginate(12)->withQueryString();

        return view('packages.index', compact('packages', 'search', 'status', 'minPrice', 'maxPrice'));
    }

    /**
     * Show the form for creating a new package.
     */
    public function create(): View
    {
        $this->authorize('create', Package::class);

        $services = Service::orderBy('name')->get();

        return view('packages.create', compact('services'));
    }

    /**
     * Store a newly created package in storage.
     */
    public function store(StorePackageRequest $request): RedirectResponse
    {
        $this->authorize('create', Package::class);

        try {
            $this->packageService->create(
                $request->validated(),
                $request->file('image')
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['image' => $e->getMessage()]);
        }

        return redirect()->route('packages.index')
            ->with('status', 'Paket wedding berhasil ditambahkan.');
    }

    /**
     * Display the specified package (management view).
     */
    public function show(Package $package): View
    {
        $this->authorize('view', $package);

        $package->load(['services' => fn ($q) => $q->orderBy('name')]);

        return view('packages.show', compact('package'));
    }

    /**
     * Show the form for editing the specified package.
     */
    public function edit(Package $package): View
    {
        $this->authorize('update', $package);

        $package->load('services');
        $services = Service::orderBy('name')->get();

        return view('packages.edit', compact('package', 'services'));
    }

    /**
     * Update the specified package in storage.
     */
    public function update(UpdatePackageRequest $request, Package $package): RedirectResponse
    {
        $this->authorize('update', $package);

        try {
            $this->packageService->update(
                $package,
                $request->validated(),
                $request->file('image'),
                $request->boolean('remove_image')
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['image' => $e->getMessage()]);
        }

        return redirect()->route('packages.index')
            ->with('status', 'Paket wedding berhasil diperbarui.');
    }

    /**
     * Toggle active/inactive status of the package.
     */
    public function toggleStatus(Package $package): RedirectResponse
    {
        $this->authorize('toggleStatus', $package);

        $updated = $this->packageService->toggleStatus($package);
        $label   = $updated->isActive() ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('packages.index')
            ->with('status', "Paket \"{$updated->name}\" berhasil {$label}.");
    }

    /**
     * Soft-delete the specified package safely.
     */
    public function destroy(Package $package): RedirectResponse
    {
        $this->authorize('delete', $package);

        $this->packageService->delete($package);

        return redirect()->route('packages.index')
            ->with('status', 'Paket wedding berhasil dihapus.');
    }

    /**
     * Display active package catalog for authenticated users (including customers).
     */
    public function catalog(Request $request): View
    {
        $this->authorize('viewCatalog', Package::class);

        $search   = trim((string) $request->query('search', ''));
        $minPrice = $request->query('min_price');
        $maxPrice = $request->query('max_price');
        $sort     = $request->query('sort', 'latest');

        $query = Package::active()
            ->with(['activeServices' => fn ($q) => $q->orderBy('name')])
            ->search($search);

        if (is_numeric($minPrice) && (float) $minPrice >= 0) {
            $query->where('price', '>=', $minPrice);
        }

        if (is_numeric($maxPrice) && (float) $maxPrice >= 0) {
            $query->where('price', '<=', $maxPrice);
        }

        match ($sort) {
            'price_asc'  => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            default      => $query->orderByDesc('created_at'),
        };

        $packages = $query->paginate(9)->withQueryString();

        return view('packages.catalog', compact('packages', 'search', 'minPrice', 'maxPrice', 'sort'));
    }

    /**
     * Display active package detail in customer catalog.
     */
    public function catalogShow(Package $package): View
    {
        $this->authorize('viewCatalogItem', $package);

        $package->load(['activeServices' => fn ($q) => $q->orderBy('name')]);

        return view('packages.catalog-show', compact('package'));
    }
}

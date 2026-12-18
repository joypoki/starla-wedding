<?php

namespace App\Http\Controllers;

use App\Http\Requests\Service\StoreServiceRequest;
use App\Http\Requests\Service\UpdateServiceRequest;
use App\Models\Service;
use App\Services\ServiceManagementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function __construct(
        protected ServiceManagementService $serviceManager
    ) {}

    /**
     * Display a listing of wedding services.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Service::class);

        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $query = Service::withCount('packages')->search($search);

        if (in_array($status, ['active', 'inactive'], true)) {
            $query->where('is_active', $status === 'active');
        }

        $services = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('services.index', compact('services', 'search', 'status'));
    }

    /**
     * Show the form for creating a new service.
     */
    public function create(): View
    {
        $this->authorize('create', Service::class);

        return view('services.create');
    }

    /**
     * Store a newly created service in storage.
     */
    public function store(StoreServiceRequest $request): RedirectResponse
    {
        $this->authorize('create', Service::class);

        try {
            $this->serviceManager->create(
                $request->validated(),
                $request->file('image')
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['image' => $e->getMessage()]);
        }

        return redirect()->route('services.index')
            ->with('status', 'Layanan berhasil ditambahkan.');
    }

    /**
     * Display the specified service.
     */
    public function show(Service $service): View
    {
        $this->authorize('view', $service);

        $service->load(['packages' => fn ($q) => $q->orderBy('name')]);

        return view('services.show', compact('service'));
    }

    /**
     * Show the form for editing the specified service.
     */
    public function edit(Service $service): View
    {
        $this->authorize('update', $service);

        return view('services.edit', compact('service'));
    }

    /**
     * Update the specified service in storage.
     */
    public function update(UpdateServiceRequest $request, Service $service): RedirectResponse
    {
        $this->authorize('update', $service);

        try {
            $this->serviceManager->update(
                $service,
                $request->validated(),
                $request->file('image'),
                $request->boolean('remove_image')
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['image' => $e->getMessage()]);
        }

        return redirect()->route('services.index')
            ->with('status', 'Layanan berhasil diperbarui.');
    }

    /**
     * Toggle active/inactive status of the service.
     */
    public function toggleStatus(Service $service): RedirectResponse
    {
        $this->authorize('toggleStatus', $service);

        $updated = $this->serviceManager->toggleStatus($service);
        $label   = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('services.index')
            ->with('status', "Layanan \"{$updated->name}\" berhasil {$label}.");
    }

    /**
     * Remove the specified service from storage if not attached to packages or booking history.
     */
    public function destroy(Service $service): RedirectResponse
    {
        $this->authorize('delete', $service);

        try {
            $this->serviceManager->delete($service);
        } catch (DomainException $e) {
            return redirect()->route('services.index')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('services.index')
            ->with('status', 'Layanan berhasil dihapus.');
    }
}

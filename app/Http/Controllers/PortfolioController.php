<?php

namespace App\Http\Controllers;

use App\Http\Requests\Portfolio\StorePortfolioRequest;
use App\Http\Requests\Portfolio\UpdatePortfolioRequest;
use App\Models\Portfolio;
use App\Models\Vendor;
use App\Services\PortfolioManagementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    public function __construct(
        protected PortfolioManagementService $portfolioService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Portfolio::class);

        $search   = trim((string) $request->query('search', ''));
        $category = Vendor::normalizeCategory($request->query('category'));
        $status   = $request->query('status');
        $active   = $request->query('active');
        $vendorId = $request->query('vendor_id');

        $query = Portfolio::with('vendor')->search($search);

        if ($category !== null) {
            $query->where('category', $category);
        }

        if (in_array($status, Portfolio::statuses(), true)) {
            $query->where('status', $status);
        }

        if ($active === '1' || $active === '0') {
            $query->where('is_active', $active === '1');
        }

        if (is_numeric($vendorId)) {
            $query->where('vendor_id', (int) $vendorId);
        }

        $portfolios = $query->orderBy('sort_order')->orderByDesc('id')->paginate(12)->withQueryString();
        $categories = Vendor::availableCategories();
        $vendors    = Vendor::orderBy('name')->get(['id', 'name', 'category', 'status']);

        $stats = [
            'total'     => Portfolio::count(),
            'published' => Portfolio::where('status', Portfolio::STATUS_PUBLISHED)->where('is_active', true)->count(),
            'draft'     => Portfolio::where('status', Portfolio::STATUS_DRAFT)->count(),
            'inactive'  => Portfolio::where('is_active', false)->count(),
            'featured'  => Portfolio::where('is_featured', true)->count(),
        ];

        return view('portfolios.index', compact(
            'portfolios',
            'categories',
            'vendors',
            'stats',
            'search',
            'category',
            'status',
            'active',
            'vendorId'
        ));
    }

    public function create(): View
    {
        $this->authorize('create', Portfolio::class);

        $vendors    = Vendor::orderBy('name')->get(['id', 'name', 'category', 'status']);
        $categories = Vendor::availableCategories();

        return view('portfolios.create', compact('vendors', 'categories'));
    }

    public function store(StorePortfolioRequest $request): RedirectResponse
    {
        $this->authorize('create', Portfolio::class);

        try {
            $portfolio = $this->portfolioService->create(
                $request->validated(),
                $request->file('image'),
                $request->user(),
                $request->ip()
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['image' => $e->getMessage()]);
        }

        return redirect()
            ->route('portfolios.show', $portfolio)
            ->with('status', "Portofolio '{$portfolio->title}' berhasil ditambahkan.");
    }

    public function show(Portfolio $portfolio): View
    {
        $this->authorize('view', $portfolio);

        $portfolio->load('vendor');

        return view('portfolios.show', compact('portfolio'));
    }

    public function edit(Portfolio $portfolio): View
    {
        $this->authorize('update', $portfolio);

        $vendors    = Vendor::orderBy('name')->get(['id', 'name', 'category', 'status']);
        $categories = Vendor::availableCategories();

        return view('portfolios.edit', compact('portfolio', 'vendors', 'categories'));
    }

    public function update(UpdatePortfolioRequest $request, Portfolio $portfolio): RedirectResponse
    {
        $this->authorize('update', $portfolio);

        try {
            $updated = $this->portfolioService->update(
                $portfolio,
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
            ->route('portfolios.show', $updated)
            ->with('status', "Portofolio '{$updated->title}' berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, Portfolio $portfolio): RedirectResponse
    {
        $this->authorize('toggleStatus', $portfolio);

        $updated = $this->portfolioService->toggleStatus($portfolio, $request->user(), $request->ip());
        $label   = $updated->isPublished() ? 'dipublikasikan' : 'dikembalikan ke draft';

        return back()->with('status', "Portofolio '{$updated->title}' berhasil {$label}.");
    }

    public function toggleActive(Request $request, Portfolio $portfolio): RedirectResponse
    {
        $this->authorize('toggleActive', $portfolio);

        $updated = $this->portfolioService->toggleActive($portfolio, $request->user(), $request->ip());
        $label   = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan (disimpan untuk histori)';

        return back()->with('status', "Portofolio '{$updated->title}' berhasil {$label}.");
    }

    public function destroy(Request $request, Portfolio $portfolio): RedirectResponse
    {
        $this->authorize('delete', $portfolio);

        $title = $portfolio->title;
        $this->portfolioService->delete($portfolio, $request->user(), $request->ip());

        return redirect()
            ->route('portfolios.index')
            ->with('status', "Portofolio '{$title}' berhasil dihapus.");
    }
}

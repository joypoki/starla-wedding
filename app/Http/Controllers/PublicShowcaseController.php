<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Portfolio;
use App\Models\Role;
use App\Models\Service;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicShowcaseController extends Controller
{
    /**
     * Public Dynamic Landing Page for guests; redirects authenticated users to their role dashboard.
     */
    public function landing(Request $request): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route(match (auth()->user()->role?->slug) {
                Role::SUPER_ADMIN     => 'super-admin.dashboard',
                Role::ADMIN           => 'admin.dashboard',
                Role::WEDDING_PLANNER => 'wedding-planner.dashboard',
                Role::CUSTOMER        => 'customer.dashboard',
                default               => 'login',
            });
        }

        $portfolios = Portfolio::publiclyVisible()
            ->with(['vendor' => fn ($q) => $q->active()])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $heroPortfolio = Portfolio::publiclyVisible()
            ->whereNotNull('image')
            ->where('image', '!=', '')
            ->with(['vendor' => fn ($q) => $q->active()])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->first(fn (Portfolio $p) => $p->image_url !== null)
            ?? $portfolios->first();

        $services = Service::active()
            ->orderBy('name')
            ->limit(6)
            ->get();

        $packages = Package::active()
            ->with(['activeServices' => fn ($q) => $q->orderBy('name')])
            ->orderBy('price')
            ->limit(6)
            ->get();

        $vendors = Vendor::active()
            ->withCount('publishedPortfolios')
            ->orderBy('name')
            ->limit(6)
            ->get();

        return view('landing', compact(
            'heroPortfolio',
            'services',
            'packages',
            'portfolios',
            'vendors'
        ));
    }
    /**
     * Public & customer read-only Vendor Catalog (active vendors only, no private contact leaks).
     */
    public function vendors(Request $request): View
    {
        $search   = trim((string) $request->query('search', ''));
        $category = Vendor::normalizeCategory($request->query('category'));

        $query = Vendor::active()
            ->withCount('publishedPortfolios')
            ->search($search);

        if ($category !== null) {
            $query->where('category', $category);
        }

        $vendors    = $query->orderBy('name')->paginate(12)->withQueryString();
        $categories = Vendor::availableCategories();

        return view('catalog.vendors.index', compact(
            'vendors',
            'categories',
            'search',
            'category'
        ));
    }

    /**
     * Public & customer read-only Vendor Detail (active vendors only).
     */
    public function vendorShow(Vendor $vendor): View
    {
        if (! $vendor->isActive()) {
            abort(404);
        }

        $vendor->load(['publishedPortfolios']);

        return view('catalog.vendors.show', compact('vendor'));
    }

    /**
     * Public & customer Portfolio Gallery (published & active portfolios only).
     */
    public function portfolios(Request $request): View
    {
        $search   = trim((string) $request->query('search', ''));
        $category = Vendor::normalizeCategory($request->query('category'));
        $vendorId = $request->query('vendor_id');

        $query = Portfolio::publiclyVisible()
            ->with(['vendor' => fn ($q) => $q->active()])
            ->search($search);

        if ($category !== null) {
            $query->where('category', $category);
        }

        if (is_numeric($vendorId)) {
            $query->where('vendor_id', (int) $vendorId);
        }

        $portfolios = $query
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $categories = Vendor::availableCategories();

        return view('catalog.portfolios.index', compact(
            'portfolios',
            'categories',
            'search',
            'category',
            'vendorId'
        ));
    }

    /**
     * Public & customer Portfolio Detail (strictly published & active only).
     */
    public function portfolioShow(Portfolio $portfolio): View
    {
        if (! $portfolio->isPubliclyVisible()) {
            abort(404);
        }

        $portfolio->load(['vendor' => fn ($q) => $q->active()]);

        $relatedPortfolios = Portfolio::publiclyVisible()
            ->where('id', '!=', $portfolio->id)
            ->when(
                $portfolio->category,
                fn ($q, $cat) => $q->where('category', $cat),
                fn ($q) => $portfolio->vendor_id ? $q->where('vendor_id', $portfolio->vendor_id) : $q
            )
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->limit(3)
            ->get();

        return view('catalog.portfolios.show', compact('portfolio', 'relatedPortfolios'));
    }
}

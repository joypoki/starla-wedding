<?php

namespace App\Http\Controllers;

use App\Http\Requests\Report\ReportFilterRequest;
use App\Services\DashboardAnalyticsService;
use App\Services\PeriodFilterService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected PeriodFilterService $periodService,
        protected DashboardAnalyticsService $analyticsService
    ) {}

    public function superAdmin(ReportFilterRequest $request): View
    {
        $period = $this->periodService->resolve($request, 'all');
        $data   = $this->analyticsService->forSuperAdmin($period);

        return view('dashboard.super-admin', array_merge($data, ['period' => $period]));
    }

    public function admin(ReportFilterRequest $request): View
    {
        $period = $this->periodService->resolve($request, 'all');
        $data   = $this->analyticsService->forAdmin($period);

        return view('dashboard.admin', array_merge($data, ['period' => $period]));
    }

    public function weddingPlanner(ReportFilterRequest $request): View
    {
        $period = $this->periodService->resolve($request, 'all');
        $data   = $this->analyticsService->forWeddingPlanner($request->user(), $period);

        return view('dashboard.wedding-planner', array_merge($data, ['period' => $period]));
    }

    public function customer(ReportFilterRequest $request): View
    {
        $period = $this->periodService->resolve($request, 'all');
        $data   = $this->analyticsService->forCustomer($request->user(), $period);

        return view('dashboard.customer', array_merge($data, ['period' => $period]));
    }
}

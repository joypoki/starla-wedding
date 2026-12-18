<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Portfolio;
use App\Models\Service;
use App\Models\User;
use App\Models\Vendor;
use App\Policies\BookingPolicy;
use App\Policies\EventPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\PackagePolicy;
use App\Policies\PaymentPolicy;
use App\Policies\PortfolioPolicy;
use App\Policies\ReportPolicy;
use App\Policies\ServicePolicy;
use App\Policies\UserPolicy;
use App\Policies\VendorPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Package::class, PackagePolicy::class);
        Gate::policy(Service::class, ServicePolicy::class);
        Gate::policy(Booking::class, BookingPolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(Event::class, EventPolicy::class);
        Gate::policy(Vendor::class, VendorPolicy::class);
        Gate::policy(Portfolio::class, PortfolioPolicy::class);

        Gate::define('reports.company', [ReportPolicy::class, 'viewCompanyReports']);
        Gate::define('reports.financial', [ReportPolicy::class, 'viewFinancialReports']);
        Gate::define('reports.events', [ReportPolicy::class, 'viewEventReport']);
        Gate::define('reports.activities', [ReportPolicy::class, 'viewActivityReport']);
        Gate::define('reports.export', [ReportPolicy::class, 'exportReport']);
    }
}

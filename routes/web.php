<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Customer\BookingController as CustomerBookingController;
use App\Http\Controllers\Customer\InvoiceController as CustomerInvoiceController;
use App\Http\Controllers\Customer\PaymentController as CustomerPaymentController;
use App\Http\Controllers\Customer\WeddingJourneyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventOperationsController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\PublicShowcaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use App\Models\Role;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Catalog & Portfolio Gallery Routes (Guest & Authenticated Read-Only)
|--------------------------------------------------------------------------
*/
Route::prefix('catalog')->group(function () {
    Route::get('vendors', [PublicShowcaseController::class, 'vendors'])->name('vendors.catalog');
    Route::get('vendors/{vendor}', [PublicShowcaseController::class, 'vendorShow'])->name('vendors.catalog.show');
    Route::get('portfolios', [PublicShowcaseController::class, 'portfolios'])->name('portfolios.gallery');
    Route::get('portfolios/{portfolio:slug}', [PublicShowcaseController::class, 'portfolioShow'])->name('portfolios.gallery.show');
});

/*
|--------------------------------------------------------------------------
| Guest Routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('login', [LoginController::class, 'login'])->name('login.attempt');
    Route::get('register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('register', [RegisterController::class, 'register'])->name('register.store');
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');

    // ── Active Package Catalog (All Authenticated Roles) ──
    Route::prefix('catalog')->group(function () {
        Route::get('packages', [PackageController::class, 'catalog'])->name('packages.catalog');
        Route::get('packages/{package}', [PackageController::class, 'catalogShow'])->name('packages.catalog.show');
    });

    // ── Protected Payment Proof File Endpoint (Authorization via PaymentPolicy::viewProof) ──
    Route::get('payments/{payment}/proof', [PaymentController::class, 'proof'])->name('payments.proof');

    // ── User Management (Super Admin & Admin) ──
    Route::middleware('role:super-admin,admin')->group(function () {
        Route::resource('users', UserController::class);
    });

    // ── Package & Service Write Management (Super Admin & Admin) ──
    Route::middleware('role:super-admin,admin')->group(function () {
        Route::get('packages/create', [PackageController::class, 'create'])->name('packages.create');
        Route::post('packages', [PackageController::class, 'store'])->name('packages.store');
        Route::get('packages/{package}/edit', [PackageController::class, 'edit'])->name('packages.edit');
        Route::put('packages/{package}', [PackageController::class, 'update'])->name('packages.update');
        Route::patch('packages/{package}/toggle-status', [PackageController::class, 'toggleStatus'])->name('packages.toggle-status');
        Route::delete('packages/{package}', [PackageController::class, 'destroy'])->name('packages.destroy');

        Route::get('services/create', [ServiceController::class, 'create'])->name('services.create');
        Route::post('services', [ServiceController::class, 'store'])->name('services.store');
        Route::get('services/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit');
        Route::put('services/{service}', [ServiceController::class, 'update'])->name('services.update');
        Route::patch('services/{service}/toggle-status', [ServiceController::class, 'toggleStatus'])->name('services.toggle-status');
        Route::delete('services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');
    });

    // ── Package & Service Read Management (Super Admin, Admin, Wedding Planner) ──
    Route::middleware('role:super-admin,admin,wedding-planner')->group(function () {
        Route::get('packages', [PackageController::class, 'index'])->name('packages.index');
        Route::get('packages/{package}', [PackageController::class, 'show'])->name('packages.show');

        Route::get('services', [ServiceController::class, 'index'])->name('services.index');
        Route::get('services/{service}', [ServiceController::class, 'show'])->name('services.show');
    });

    // ── Booking Management (Admin & Super Admin write; Wedding Planner read-only assigned) ──
    Route::middleware('role:super-admin,admin')->group(function () {
        Route::patch('bookings/{booking}/status', [BookingController::class, 'updateStatus'])->name('bookings.update-status');
    });

    Route::middleware('role:super-admin,admin,wedding-planner')->group(function () {
        Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    });

    // ── Invoice & Payment Management (Super Admin & Admin ONLY) ──
    Route::middleware('role:super-admin,admin')->group(function () {
        Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
        Route::post('bookings/{booking}/invoice', [InvoiceController::class, 'generateFromBooking'])->name('invoices.generate');
        Route::patch('invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel');

        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::patch('payments/{payment}/verify', [PaymentController::class, 'verify'])->name('payments.verify');
    });

    // ── Event & Wedding Journey Management (Super Admin & Admin full; Wedding Planner assigned only) ──
    Route::middleware('role:super-admin,admin')->group(function () {
        Route::get('events/create', [EventController::class, 'create'])->name('events.create');
        Route::post('events', [EventController::class, 'store'])->name('events.store');
        Route::post('bookings/{booking}/event', [EventController::class, 'generateFromBooking'])->name('events.generate');
        Route::put('events/{event}', [EventController::class, 'update'])->name('events.update');
        Route::patch('events/{event}/status', [EventController::class, 'updateStatus'])->name('events.update-status');

        Route::post('events/{event}/staff', [EventOperationsController::class, 'assignStaff'])->name('events.staff.assign');
        Route::patch('events/{event}/staff/{eventStaff}', [EventOperationsController::class, 'updateStaff'])->name('events.staff.update');
        Route::delete('events/{event}/staff/{eventStaff}', [EventOperationsController::class, 'removeStaff'])->name('events.staff.remove');

        Route::post('events/{event}/vendors', [EventOperationsController::class, 'assignVendor'])->name('events.vendors.assign');
        Route::patch('events/{event}/vendors/{eventVendor}', [EventOperationsController::class, 'updateVendor'])->name('events.vendors.update');
        Route::delete('events/{event}/vendors/{eventVendor}', [EventOperationsController::class, 'removeVendor'])->name('events.vendors.remove');
    });

    Route::middleware('role:super-admin,admin,wedding-planner')->group(function () {
        Route::get('events', [EventController::class, 'index'])->name('events.index');
        Route::get('events/{event}', [EventController::class, 'show'])->name('events.show');

        Route::post('events/{event}/checklists', [EventOperationsController::class, 'storeChecklist'])->name('events.checklists.store');
        Route::patch('events/{event}/checklists/{checklistItem}', [EventOperationsController::class, 'updateChecklist'])->name('events.checklists.update');
        Route::delete('events/{event}/checklists/{checklistItem}', [EventOperationsController::class, 'destroyChecklist'])->name('events.checklists.destroy');
        Route::post('events/{event}/checklists/apply-templates', [EventOperationsController::class, 'applyChecklistTemplates'])->name('events.checklists.apply-templates');

        Route::post('events/{event}/timelines', [EventOperationsController::class, 'storeTimeline'])->name('events.timelines.store');
        Route::patch('events/{event}/timelines/{timeline}', [EventOperationsController::class, 'updateTimeline'])->name('events.timelines.update');
        Route::delete('events/{event}/timelines/{timeline}', [EventOperationsController::class, 'destroyTimeline'])->name('events.timelines.destroy');

        Route::post('events/{event}/rundowns', [EventOperationsController::class, 'storeRundown'])->name('events.rundowns.store');
        Route::patch('events/{event}/rundowns/{rundown}', [EventOperationsController::class, 'updateRundown'])->name('events.rundowns.update');
        Route::post('events/{event}/rundowns/{rundown}/items', [EventOperationsController::class, 'storeRundownItem'])->name('events.rundowns.items.store');
        Route::patch('events/{event}/rundowns/{rundown}/items/{item}', [EventOperationsController::class, 'updateRundownItem'])->name('events.rundowns.items.update');
        Route::delete('events/{event}/rundowns/{rundown}/items/{item}', [EventOperationsController::class, 'destroyRundownItem'])->name('events.rundowns.items.destroy');
        Route::get('events/{event}/rundowns/{rundown}/print', [EventOperationsController::class, 'printRundown'])->name('events.rundowns.print');
    });

    // ── Vendor & Portfolio Management (Super Admin & Admin full; Wedding Planner assigned-vendor read-only) ──
    Route::middleware('role:super-admin,admin')->group(function () {
        Route::get('vendors/create', [VendorController::class, 'create'])->name('vendors.create');
        Route::post('vendors', [VendorController::class, 'store'])->name('vendors.store');
        Route::get('vendors/{vendor}/edit', [VendorController::class, 'edit'])->name('vendors.edit');
        Route::put('vendors/{vendor}', [VendorController::class, 'update'])->name('vendors.update');
        Route::patch('vendors/{vendor}/toggle-status', [VendorController::class, 'toggleStatus'])->name('vendors.toggle-status');
        Route::delete('vendors/{vendor}', [VendorController::class, 'destroy'])->name('vendors.destroy');

        Route::get('portfolios', [PortfolioController::class, 'index'])->name('portfolios.index');
        Route::get('portfolios/create', [PortfolioController::class, 'create'])->name('portfolios.create');
        Route::post('portfolios', [PortfolioController::class, 'store'])->name('portfolios.store');
        Route::get('portfolios/{portfolio}', [PortfolioController::class, 'show'])->name('portfolios.show');
        Route::get('portfolios/{portfolio}/edit', [PortfolioController::class, 'edit'])->name('portfolios.edit');
        Route::put('portfolios/{portfolio}', [PortfolioController::class, 'update'])->name('portfolios.update');
        Route::patch('portfolios/{portfolio}/toggle-status', [PortfolioController::class, 'toggleStatus'])->name('portfolios.toggle-status');
        Route::patch('portfolios/{portfolio}/toggle-active', [PortfolioController::class, 'toggleActive'])->name('portfolios.toggle-active');
        Route::delete('portfolios/{portfolio}', [PortfolioController::class, 'destroy'])->name('portfolios.destroy');
    });

    Route::middleware('role:super-admin,admin,wedding-planner')->group(function () {
        Route::get('vendors', [VendorController::class, 'index'])->name('vendors.index');
        Route::get('vendors/{vendor}', [VendorController::class, 'show'])->name('vendors.show');
    });

    // ── Integrated Reports & Exports ──
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::middleware('role:super-admin,admin')->group(function () {
            Route::get('/', [ReportController::class, 'index'])->name('index');
            Route::get('bookings', [ReportController::class, 'bookings'])->name('bookings');
            Route::get('financial', [ReportController::class, 'financial'])->name('financial');
            Route::get('invoices', [ReportController::class, 'invoices'])->name('invoices');
            Route::get('payments', [ReportController::class, 'payments'])->name('payments');
            Route::get('packages', [ReportController::class, 'packages'])->name('packages');
            Route::get('vendors', [ReportController::class, 'vendors'])->name('vendors');
        });

        Route::middleware('role:super-admin,admin,wedding-planner')->group(function () {
            Route::get('events', [ReportController::class, 'events'])->name('events');
            Route::get('activities', [ReportController::class, 'activities'])->name('activities');
            Route::get('{type}/export', [ReportController::class, 'export'])->name('export');
            Route::get('{type}/print', [ReportController::class, 'print'])->name('print');
        });
    });

    // ── Super Admin ──
    Route::prefix('super-admin')
        ->middleware('role:super-admin')
        ->name('super-admin.')
        ->group(function () {
            Route::get('dashboard', [DashboardController::class, 'superAdmin'])->name('dashboard');
        });

    // ── Admin ──
    Route::prefix('admin')
        ->middleware('role:super-admin,admin')
        ->name('admin.')
        ->group(function () {
            Route::get('dashboard', [DashboardController::class, 'admin'])->name('dashboard');
        });

    // ── Wedding Planner ──
    Route::prefix('wedding-planner')
        ->middleware('role:super-admin,admin,wedding-planner')
        ->name('wedding-planner.')
        ->group(function () {
            Route::get('dashboard', [DashboardController::class, 'weddingPlanner'])->name('dashboard');
        });

    // ── Customer Dashboard, Bookings, Invoices, Payments & Wedding Journey ──
    Route::prefix('customer')
        ->middleware('role:super-admin,customer')
        ->name('customer.')
        ->group(function () {
            Route::get('dashboard', [DashboardController::class, 'customer'])->name('dashboard');
        });

    Route::prefix('customer/bookings')
        ->middleware('role:customer')
        ->name('customer.bookings.')
        ->group(function () {
            Route::get('/', [CustomerBookingController::class, 'index'])->name('index');
            Route::get('create/{package}', [CustomerBookingController::class, 'create'])->name('create');
            Route::post('confirm', [CustomerBookingController::class, 'confirm'])->name('confirm');
            Route::post('/', [CustomerBookingController::class, 'store'])->name('store');
            Route::get('{booking}/success', [CustomerBookingController::class, 'success'])->name('success');
            Route::get('{booking}', [CustomerBookingController::class, 'show'])->name('show');
            Route::patch('{booking}/cancel', [CustomerBookingController::class, 'cancel'])->name('cancel');
        });

    Route::prefix('customer/invoices')
        ->middleware('role:customer')
        ->name('customer.invoices.')
        ->group(function () {
            Route::get('/', [CustomerInvoiceController::class, 'index'])->name('index');
            Route::get('{invoice}', [CustomerInvoiceController::class, 'show'])->name('show');
            Route::get('{invoice}/print', [CustomerInvoiceController::class, 'print'])->name('print');
            Route::get('{invoice}/pay', [CustomerPaymentController::class, 'create'])->name('pay');
            Route::post('{invoice}/pay', [CustomerPaymentController::class, 'store'])->name('pay.store');
        });

    Route::prefix('customer/payments')
        ->middleware('role:customer')
        ->name('customer.payments.')
        ->group(function () {
            Route::get('/', [CustomerPaymentController::class, 'index'])->name('index');
            Route::get('{payment}', [CustomerPaymentController::class, 'show'])->name('show');
        });

    Route::prefix('customer/journey')
        ->middleware('role:customer')
        ->name('customer.journey.')
        ->group(function () {
            Route::get('/', [WeddingJourneyController::class, 'index'])->name('index');
            Route::get('{event}', [WeddingJourneyController::class, 'show'])->name('show');
            Route::get('{event}/rundowns/{rundown}/print', [WeddingJourneyController::class, 'printRundown'])->name('rundowns.print');
        });
});

/*
|--------------------------------------------------------------------------
| Public Landing Page (Guest) & Role Dashboard Redirect (Authenticated)
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicShowcaseController::class, 'landing'])->name('landing');

{{-- resources/views/components/sidebar.blade.php --}}
@php
    // Get current user role slug
    $roleSlug = auth()->user()?->role?->slug ?? 'guest';
    $menuItems = config('dashboard_menu')[$roleSlug] ?? [];
@endphp

<!-- Desktop Sidebar -->
<div class="bg-warm-ivory border-r border-champagne-100 w-64 h-full hidden lg:block" style="background-color:#F8F5F0;">
    <div class="flex flex-col h-full">
        <!-- Logo -->
        <div class="flex items-center gap-3 px-6 py-4 border-b border-champagne-50">
            <span class="font-display text-2xl font-bold text-brown">STARLA</span>
            <span class="text-sm text-brown-light">Wedding Organizer</span>
        </div>
        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto py-2">
            @foreach($menuItems as $item)
                @php
                    $isActive = $item['available'] && match ($item['route']) {
                        'packages.catalog'        => request()->routeIs('packages.catalog*'),
                        'packages.index'          => request()->routeIs('packages.*') && ! request()->routeIs('packages.catalog*'),
                        'vendors.catalog'         => request()->routeIs('vendors.catalog*'),
                        'vendors.index'           => request()->routeIs('vendors.*') && ! request()->routeIs('vendors.catalog*'),
                        'portfolios.gallery'      => request()->routeIs('portfolios.gallery*'),
                        'portfolios.index'        => request()->routeIs('portfolios.*') && ! request()->routeIs('portfolios.gallery*'),
                        'services.index'          => request()->routeIs('services.*'),
                        'users.index'             => request()->routeIs('users.*'),
                        'bookings.index'          => request()->routeIs('bookings.*'),
                        'events.index'            => request()->routeIs('events.*'),
                        'invoices.index'          => request()->routeIs('invoices.*'),
                        'payments.index'          => request()->routeIs('payments.*'),
                        'reports.index'           => request()->routeIs('reports.*') && ! request()->routeIs('reports.activities'),
                        'reports.activities'      => request()->routeIs('reports.activities'),
                        'reports.events'          => request()->routeIs('reports.events'),
                        'customer.bookings.index' => request()->routeIs('customer.bookings.*'),
                        'customer.journey.index'  => request()->routeIs('customer.journey.*'),
                        'customer.invoices.index' => request()->routeIs('customer.invoices.*'),
                        'customer.payments.index' => request()->routeIs('customer.payments.*'),
                        default                   => request()->routeIs($item['route']),
                    };
                @endphp
                <x-navigation-item
                    :label="$item['label']"
                    :icon="$item['icon']"
                    :route="$item['route']"
                    :active="$isActive"
                    :available="$item['available']"
                />
            @endforeach
        </nav>
    </div>
</div>

<!-- Mobile Drawer (hidden on large screens) -->
<div x-show="sidebarOpen" @click.away="sidebarOpen = false" class="fixed inset-y-0 left-0 z-30 w-64 bg-white border-r border-champagne-100 lg:hidden" style="display: none;">
    <div class="flex flex-col h-full">
        <div class="flex items-center gap-3 px-6 py-4 border-b border-champagne-50">
            <span class="font-display text-2xl font-bold text-brown">STARLA</span>
            <span class="text-sm text-brown-light">Wedding Organizer</span>
        </div>
        <nav class="flex-1 overflow-y-auto py-2">
            @foreach($menuItems as $item)
                @php
                    $isActive = $item['available'] && match ($item['route']) {
                        'packages.catalog'        => request()->routeIs('packages.catalog*'),
                        'packages.index'          => request()->routeIs('packages.*') && ! request()->routeIs('packages.catalog*'),
                        'vendors.catalog'         => request()->routeIs('vendors.catalog*'),
                        'vendors.index'           => request()->routeIs('vendors.*') && ! request()->routeIs('vendors.catalog*'),
                        'portfolios.gallery'      => request()->routeIs('portfolios.gallery*'),
                        'portfolios.index'        => request()->routeIs('portfolios.*') && ! request()->routeIs('portfolios.gallery*'),
                        'services.index'          => request()->routeIs('services.*'),
                        'users.index'             => request()->routeIs('users.*'),
                        'bookings.index'          => request()->routeIs('bookings.*'),
                        'events.index'            => request()->routeIs('events.*'),
                        'invoices.index'          => request()->routeIs('invoices.*'),
                        'payments.index'          => request()->routeIs('payments.*'),
                        'reports.index'           => request()->routeIs('reports.*') && ! request()->routeIs('reports.activities'),
                        'reports.activities'      => request()->routeIs('reports.activities'),
                        'reports.events'          => request()->routeIs('reports.events'),
                        'customer.bookings.index' => request()->routeIs('customer.bookings.*'),
                        'customer.journey.index'  => request()->routeIs('customer.journey.*'),
                        'customer.invoices.index' => request()->routeIs('customer.invoices.*'),
                        'customer.payments.index' => request()->routeIs('customer.payments.*'),
                        default                   => request()->routeIs($item['route']),
                    };
                @endphp
                <x-navigation-item
                    :label="$item['label']"
                    :icon="$item['icon']"
                    :route="$item['route']"
                    :active="$isActive"
                    :available="$item['available']"
                />
            @endforeach
        </nav>
    </div>
</div>

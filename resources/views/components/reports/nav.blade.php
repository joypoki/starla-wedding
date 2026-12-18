@php
    $user = auth()->user();
    $isAdminOrSa = $user && ($user->isSuperAdmin() || $user->isAdmin());
    $tabs = [];

    if ($isAdminOrSa) {
        $tabs = [
            ['label' => 'Ringkasan', 'route' => 'reports.index'],
            ['label' => 'Booking', 'route' => 'reports.bookings'],
            ['label' => 'Keuangan', 'route' => 'reports.financial'],
            ['label' => 'Invoice', 'route' => 'reports.invoices'],
            ['label' => 'Pembayaran', 'route' => 'reports.payments'],
            ['label' => 'Event', 'route' => 'reports.events'],
            ['label' => 'Paket & Layanan', 'route' => 'reports.packages'],
            ['label' => 'Vendor & Portofolio', 'route' => 'reports.vendors'],
            ['label' => 'Aktivitas Sistem', 'route' => 'reports.activities'],
        ];
    } elseif ($user && $user->isWeddingPlanner()) {
        $tabs = [
            ['label' => 'Laporan Event Saya', 'route' => 'reports.events'],
            ['label' => 'Aktivitas Event Saya', 'route' => 'reports.activities'],
        ];
    }
@endphp

@if (! empty($tabs))
    <div class="mb-6 flex flex-wrap gap-2 border-b border-champagne/50 pb-3">
        @foreach ($tabs as $tab)
            @php $active = request()->routeIs($tab['route']); @endphp
            <a href="{{ route($tab['route']) }}"
               class="rounded-lg px-3.5 py-2 text-xs font-medium transition-colors {{ $active ? 'bg-gold text-warm-white shadow-sm' : 'bg-ivory text-brown hover:bg-champagne/40' }}">
                {{ $tab['label'] }}
            </a>
        @endforeach
    </div>
@endif

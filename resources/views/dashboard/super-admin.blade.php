@extends('layouts.app')

@section('title', 'Dashboard Super Admin')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="page-title">Dashboard Super Admin</h1>
        <p class="page-subtitle">Pusat pemantauan seluruh operasional, transaksi keuangan, vendor, dan portofolio STARLA Wedding Organizer.</p>
    </div>
    <a href="{{ route('reports.index', request()->query()) }}" class="btn-primary shrink-0">Buka Pusat Laporan</a>
</div>

<x-period-filter-bar :action="route('super-admin.dashboard')" :period="$period" />

{{-- 18 Key Business Metrics (Section C) --}}
<div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6 mb-8">
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Pengguna</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total_users'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Customer</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total_customers'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Admin</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total_admins'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Wedding Planner</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total_planners'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Vendor Aktif</p>
        <p class="mt-1 font-display text-2xl font-bold text-gold-dark">{{ $stats['active_vendors'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Paket Aktif</p>
        <p class="mt-1 font-display text-2xl font-bold text-gold-dark">{{ $stats['active_packages'] }}</p>
    </div>

    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Booking</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total_bookings'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Booking Pending</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $stats['pending_bookings'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Booking Confirmed</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $stats['confirmed_bookings'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Booking Rejected</p>
        <p class="mt-1 font-display text-2xl font-bold text-red-700">{{ $stats['rejected_bookings'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Booking Cancelled</p>
        <p class="mt-1 font-display text-2xl font-bold text-gray-600">{{ $stats['cancelled_bookings'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Invoice Lunas</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $stats['paid_invoices_count'] }}</p>
    </div>

    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Event</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total_events'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Event Aktif</p>
        <p class="mt-1 font-display text-2xl font-bold text-gold-dark">{{ $stats['active_events'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Event Selesai</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $stats['completed_events'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Pembayaran Pending</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $stats['pending_payments'] }}</p>
    </div>
    <div class="card-luxury p-4">
        <p class="text-xs text-brown-light">Pendapatan Terverifikasi</p>
        <p class="mt-1 font-display text-lg font-bold text-green-700">Rp {{ number_format((float) $stats['verified_revenue'], 0, ',', '.') }}</p>
    </div>
    <div class="card-luxury p-4">
        <p class="text-xs text-brown-light">Total Sisa Tagihan</p>
        <p class="mt-1 font-display text-lg font-bold text-gold-dark">Rp {{ number_format((float) $stats['remaining_balance'], 0, ',', '.') }}</p>
    </div>
</div>

{{-- Charts Grid --}}
<div class="grid grid-cols-1 gap-6 lg:grid-cols-2 mb-8">
    <x-charts.line-chart
        title="Tren Pengajuan Booking"
        :subtitle="'Sumber: bookings.created_at | Periode: ' . $period['label']"
        :items="$charts['booking_trend']"
    />

    <x-charts.donut-chart
        title="Distribusi Status Booking"
        :subtitle="'Periode: ' . $period['label']"
        :items="$charts['booking_status']"
    />

    <x-charts.bar-chart
        title="Pendapatan Terverifikasi Bulanan"
        :subtitle="'Hanya payments.status = verified | Periode: ' . $period['label']"
        :items="$charts['revenue_monthly']"
        :isCurrency="true"
    />

    <x-charts.donut-chart
        title="Distribusi Status Event"
        :subtitle="'Sumber: events.start_date | Periode: ' . $period['label']"
        :items="$charts['event_status']"
    />

    <x-charts.bar-chart
        title="Perbandingan Pengajuan vs Persetujuan"
        :subtitle="'Periode: ' . $period['label']"
        :items="$charts['booking_approval_vs_submission']"
    />

    <x-charts.bar-chart
        title="Distribusi Progres Persiapan Event"
        :subtitle="'Dihitung dari checklist aktual | Periode: ' . $period['label']"
        :items="$charts['event_progress']"
        unit="event"
    />
</div>

{{-- Operational Tables --}}
<div class="grid grid-cols-1 gap-6 lg:grid-cols-2 mb-6">
    <div class="card">
        <div class="flex items-center justify-between border-b border-champagne/40 pb-3 mb-4">
            <h2 class="font-display text-lg font-semibold text-brown">Booking Terbaru</h2>
            <a href="{{ route('reports.bookings') }}" class="text-xs text-gold-dark hover:underline">Laporan Booking</a>
        </div>
        @if ($recentBookings->isEmpty())
            <p class="text-sm text-brown-light">Belum ada data pengajuan booking.</p>
        @else
            <div class="overflow-x-auto">
                <table class="table-luxury w-full">
                    <thead>
                        <tr><th>Kode</th><th>Customer</th><th>Tanggal Acara</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($recentBookings as $b)
                            <tr>
                                <td class="font-semibold"><a href="{{ route('bookings.show', $b) }}" class="text-gold-dark hover:underline">{{ $b->booking_code }}</a></td>
                                <td>{{ $b->customer?->user?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap">{{ $b->event_date?->translatedFormat('d M Y') }}</td>
                                <td><span class="badge badge-gold">{{ $b->statusLabel() }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <div class="flex items-center justify-between border-b border-champagne/40 pb-3 mb-4">
            <h2 class="font-display text-lg font-semibold text-brown">Pembayaran Terbaru</h2>
            <a href="{{ route('reports.payments') }}" class="text-xs text-gold-dark hover:underline">Laporan Pembayaran</a>
        </div>
        @if ($recentPayments->isEmpty())
            <p class="text-sm text-brown-light">Belum ada data pembayaran.</p>
        @else
            <div class="overflow-x-auto">
                <table class="table-luxury w-full">
                    <thead>
                        <tr><th>Kode</th><th>Customer</th><th>Nominal</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($recentPayments as $p)
                            <tr>
                                <td class="font-semibold"><a href="{{ route('payments.show', $p) }}" class="text-gold-dark hover:underline">{{ $p->payment_code }}</a></td>
                                <td>{{ $p->invoice?->booking?->customer?->user?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap">Rp {{ number_format((float) $p->amount, 0, ',', '.') }}</td>
                                <td><span class="badge badge-gold">{{ ucfirst($p->status) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="card">
        <div class="flex items-center justify-between border-b border-champagne/40 pb-3 mb-4">
            <h2 class="font-display text-base font-semibold text-brown">Event Terdekat</h2>
            <a href="{{ route('reports.events') }}" class="text-xs text-gold-dark hover:underline">Lihat</a>
        </div>
        @if ($upcomingEvents->isEmpty())
            <p class="text-sm text-brown-light">Belum ada jadwal event mendatang.</p>
        @else
            <ul class="space-y-2.5 text-xs">
                @foreach ($upcomingEvents as $ev)
                    <li class="flex items-center justify-between gap-2 border-b border-champagne/30 pb-2 last:border-none">
                        <div>
                            <a href="{{ route('events.show', $ev) }}" class="font-semibold text-brown hover:underline">{{ $ev->event_name }}</a>
                            <p class="text-brown-light">{{ $ev->start_date?->translatedFormat('d M Y') }} · {{ $ev->venue ?: 'Lokasi TBD' }}</p>
                        </div>
                        <span class="badge badge-gold">{{ $ev->statusLabel() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <div class="flex items-center justify-between border-b border-champagne/40 pb-3 mb-4">
            <h2 class="font-display text-base font-semibold text-brown">Aktivitas Sistem Terbaru</h2>
            <a href="{{ route('reports.activities') }}" class="text-xs text-gold-dark hover:underline">Log Lengkap</a>
        </div>
        @if ($recentAuditLogs->isEmpty())
            <p class="text-sm text-brown-light">Belum ada catatan aktivitas sistem.</p>
        @else
            <ul class="space-y-2 text-xs">
                @foreach ($recentAuditLogs as $log)
                    <li class="border-l-2 border-champagne pl-2.5">
                        <p class="font-medium text-brown">{{ $log->description }}</p>
                        <p class="text-[11px] text-brown-light">{{ $log->user?->name ?? 'Sistem' }} · {{ $log->created_at?->diffForHumans() }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <div class="flex items-center justify-between border-b border-champagne/40 pb-3 mb-4">
            <h2 class="font-display text-base font-semibold text-brown">Customer Terbaru</h2>
            <a href="{{ route('users.index') }}" class="text-xs text-gold-dark hover:underline">Pengguna</a>
        </div>
        @if ($recentCustomers->isEmpty())
            <p class="text-sm text-brown-light">Belum ada customer terdaftar.</p>
        @else
            <ul class="space-y-2.5 text-xs">
                @foreach ($recentCustomers as $cust)
                    <li class="flex items-center justify-between gap-2 border-b border-champagne/30 pb-2 last:border-none">
                        <div class="min-w-0">
                            <p class="font-semibold text-brown truncate">{{ $cust->name }}</p>
                            <p class="text-brown-light truncate">{{ $cust->email }}</p>
                        </div>
                        <span class="text-[11px] text-brown-light shrink-0">{{ $cust->created_at?->translatedFormat('d M Y') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="page-title">Dashboard Admin</h1>
        <p class="page-subtitle">Selamat datang, {{ Auth::user()->name }}. Pantau operasional booking, event, keuangan, vendor, dan portofolio.</p>
    </div>
    <div class="flex flex-wrap gap-2 shrink-0">
        <a href="{{ route('reports.index', request()->query()) }}" class="btn-secondary">Laporan Terpadu</a>
        <a href="{{ route('bookings.index') }}" class="btn-primary">Kelola Booking</a>
    </div>
</div>

<x-period-filter-bar :action="route('admin.dashboard')" :period="$period" />

{{-- 12 Admin Metrics (Section D) --}}
<div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6 mb-8">
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Customer</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total_customers'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Booking</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total_bookings'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Menunggu Verifikasi</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $stats['pending_bookings'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Booking Disetujui</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $stats['confirmed_bookings'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Event Aktif</p>
        <p class="mt-1 font-display text-2xl font-bold text-gold-dark">{{ $stats['active_events'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Event Mendekati Hari-H</p>
        <p class="mt-1 font-display text-2xl font-bold text-blue-700">{{ $stats['upcoming_events_soon'] }}</p>
    </div>

    <div class="card-luxury p-4 col-span-2 sm:col-span-1 lg:col-span-2">
        <p class="text-xs text-brown-light">Pendapatan Terverifikasi</p>
        <p class="mt-1 font-display text-lg font-bold text-green-700">Rp {{ number_format((float) $stats['verified_revenue'], 0, ',', '.') }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Pembayaran Pending</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $stats['pending_payments'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Invoice Belum Lunas</p>
        <p class="mt-1 font-display text-2xl font-bold text-red-700">{{ $stats['unpaid_invoices_count'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Vendor / Paket Aktif</p>
        <p class="mt-1 font-display text-xl font-bold text-brown">{{ $stats['active_vendors'] }} / {{ $stats['active_packages'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Rata-rata Progress Event</p>
        <p class="mt-1 font-display text-2xl font-bold text-gold-dark">{{ $stats['avg_event_progress'] }}%</p>
    </div>
</div>

{{-- Charts --}}
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3 mb-8">
    <x-charts.line-chart
        title="Tren Pengajuan Booking"
        :subtitle="'Periode: ' . $period['label']"
        :items="$charts['booking_trend']"
    />
    <x-charts.bar-chart
        title="Pendapatan Terverifikasi"
        :subtitle="'Periode: ' . $period['label']"
        :items="$charts['revenue_monthly']"
        :isCurrency="true"
    />
    <x-charts.donut-chart
        title="Distribusi Status Event"
        :subtitle="'Periode: ' . $period['label']"
        :items="$charts['event_status']"
    />
</div>

{{-- Tables --}}
<div class="grid grid-cols-1 gap-6 lg:grid-cols-2 mb-6">
    <div class="card">
        <div class="flex items-center justify-between border-b border-champagne/40 pb-3 mb-4">
            <h2 class="font-display text-lg font-semibold text-brown">Pengajuan Booking Terbaru</h2>
            <a href="{{ route('bookings.index') }}" class="text-xs text-gold-dark hover:underline">Lihat Semua</a>
        </div>
        @if ($recentBookings->isEmpty())
            <p class="text-sm text-brown-light">Belum ada pengajuan booking.</p>
        @else
            <div class="overflow-x-auto">
                <table class="table-luxury w-full">
                    <thead>
                        <tr><th>Kode</th><th>Customer</th><th>Tanggal Acara</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($recentBookings as $booking)
                            <tr>
                                <td class="font-semibold">{{ $booking->booking_code }}</td>
                                <td>{{ $booking->customer?->user?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap">{{ $booking->event_date->translatedFormat('d M Y') }}</td>
                                <td><span class="badge badge-gold">{{ $booking->statusLabel() }}</span></td>
                                <td><a href="{{ route('bookings.show', $booking) }}" class="text-xs text-gold-dark hover:underline">Detail</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <div class="flex items-center justify-between border-b border-champagne/40 pb-3 mb-4">
            <h2 class="font-display text-lg font-semibold text-brown">Pembayaran Menunggu Verifikasi</h2>
            <a href="{{ route('payments.index') }}" class="text-xs text-gold-dark hover:underline">Verifikasi</a>
        </div>
        @if ($pendingPaymentsList->isEmpty())
            <p class="text-sm text-brown-light">Tidak ada pembayaran yang menunggu verifikasi.</p>
        @else
            <div class="overflow-x-auto">
                <table class="table-luxury w-full">
                    <thead>
                        <tr><th>Kode</th><th>Customer</th><th>Nominal</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($pendingPaymentsList as $p)
                            <tr>
                                <td class="font-semibold">{{ $p->payment_code }}</td>
                                <td>{{ $p->invoice?->booking?->customer?->user?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap">Rp {{ number_format((float) $p->amount, 0, ',', '.') }}</td>
                                <td><a href="{{ route('payments.show', $p) }}" class="text-xs text-gold-dark hover:underline">Periksa</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="card">
        <div class="flex items-center justify-between border-b border-champagne/40 pb-3 mb-4">
            <h2 class="font-display text-lg font-semibold text-brown">Event Mendatang</h2>
            <a href="{{ route('events.index') }}" class="text-xs text-gold-dark hover:underline">Semua Event</a>
        </div>
        @if ($upcomingEvents->isEmpty())
            <p class="text-sm text-brown-light">Belum ada event mendatang.</p>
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
            <h2 class="font-display text-lg font-semibold text-brown">Aktivitas Terbaru</h2>
            <a href="{{ route('reports.activities') }}" class="text-xs text-gold-dark hover:underline">Laporan Aktivitas</a>
        </div>
        @if ($recentActivities->isEmpty())
            <p class="text-sm text-brown-light">Belum ada catatan aktivitas.</p>
        @else
            <ul class="space-y-2 text-xs">
                @foreach ($recentActivities as $act)
                    <li class="border-l-2 border-gold pl-2.5">
                        <p class="text-brown font-medium">{{ $act->description }}</p>
                        <p class="text-brown-light text-[11px]">{{ $act->user?->name ?? 'Sistem' }} · {{ $act->created_at?->diffForHumans() }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection

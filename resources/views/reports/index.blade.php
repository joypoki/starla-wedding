@extends('layouts.app')

@section('title', 'Pusat Laporan Terpadu')

@section('content')
<div class="mb-6">
    <h1 class="page-title">Pusat Laporan Terpadu STARLA</h1>
    <p class="page-subtitle">Ringkasan analitik nyata dari seluruh modul booking, keuangan, event, paket, vendor, dan aktivitas sistem.</p>
</div>

<x-reports.nav />

<x-period-filter-bar :action="route('reports.index')" :period="$period" />

<div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
    <a href="{{ route('reports.bookings', request()->query()) }}" class="card-luxury hover:shadow-luxury transition space-y-2">
        <div class="flex items-center justify-between">
            <h2 class="font-display text-lg font-bold text-brown">Laporan Booking</h2>
            <span class="badge badge-gold">{{ $bookings['total'] }} Total</span>
        </div>
        <p class="text-xs text-brown-light">Disetujui: {{ $bookings['confirmed'] }} · Pending: {{ $bookings['pending'] }} · Rasio Disetujui: {{ $bookings['approval_rate_decided'] }}%</p>
        <p class="text-xs font-semibold text-gold-dark pt-1">Buka Detail & Export &rarr;</p>
    </a>

    <a href="{{ route('reports.financial', request()->query()) }}" class="card-luxury hover:shadow-luxury transition space-y-2">
        <div class="flex items-center justify-between">
            <h2 class="font-display text-lg font-bold text-brown">Laporan Pendapatan</h2>
            <span class="badge badge-gold">Verified Only</span>
        </div>
        <p class="text-xs text-brown-light">Diterima: Rp {{ number_format((float) $financial['verified_revenue'], 0, ',', '.') }} · Pending: Rp {{ number_format((float) $financial['pending_payment_total'], 0, ',', '.') }}</p>
        <p class="text-xs font-semibold text-gold-dark pt-1">Buka Rekonsiliasi & Tren &rarr;</p>
    </a>

    <a href="{{ route('reports.invoices', request()->query()) }}" class="card-luxury hover:shadow-luxury transition space-y-2">
        <div class="flex items-center justify-between">
            <h2 class="font-display text-lg font-bold text-brown">Laporan Invoice</h2>
            <span class="badge badge-gold">{{ $financial['active_invoices_count'] }} Aktif</span>
        </div>
        <p class="text-xs text-brown-light">Lunas: {{ $financial['paid_invoices_count'] }} · Sisa Tagihan: Rp {{ number_format((float) $financial['remaining_balance'], 0, ',', '.') }}</p>
        <p class="text-xs font-semibold text-gold-dark pt-1">Buka Buku Invoice &rarr;</p>
    </a>

    <a href="{{ route('reports.payments', request()->query()) }}" class="card-luxury hover:shadow-luxury transition space-y-2">
        <div class="flex items-center justify-between">
            <h2 class="font-display text-lg font-bold text-brown">Laporan Pembayaran</h2>
            <span class="badge badge-gold">{{ $financial['verified_payment_count'] }} Verified</span>
        </div>
        <p class="text-xs text-brown-light">Pending: {{ $financial['pending_payment_count'] }} transaksi · Ditolak: {{ $financial['rejected_payment_count'] }} transaksi</p>
        <p class="text-xs font-semibold text-gold-dark pt-1">Buka Riwayat Pembayaran &rarr;</p>
    </a>

    <a href="{{ route('reports.events', request()->query()) }}" class="card-luxury hover:shadow-luxury transition space-y-2">
        <div class="flex items-center justify-between">
            <h2 class="font-display text-lg font-bold text-brown">Laporan Event</h2>
            <span class="badge badge-gold">{{ $events['total'] }} Event</span>
        </div>
        <p class="text-xs text-brown-light">Rata-rata progres checklist: {{ $events['avg_progress'] }}% · Selesai: {{ $events['completed'] }}</p>
        <p class="text-xs font-semibold text-gold-dark pt-1">Buka Progres Operasional &rarr;</p>
    </a>

    <a href="{{ route('reports.packages', request()->query()) }}" class="card-luxury hover:shadow-luxury transition space-y-2">
        <div class="flex items-center justify-between">
            <h2 class="font-display text-lg font-bold text-brown">Paket & Layanan</h2>
            <span class="badge badge-gold">{{ $packages['active_packages'] }} Paket Aktif</span>
        </div>
        <p class="text-xs text-brown-light">Total Paket: {{ $packages['total_packages'] }} · Layanan Aktif: {{ $packages['active_services'] }}/{{ $packages['total_services'] }}</p>
        <p class="text-xs font-semibold text-gold-dark pt-1">Buka Analisis Paket &rarr;</p>
    </a>

    <a href="{{ route('reports.vendors', request()->query()) }}" class="card-luxury hover:shadow-luxury transition space-y-2">
        <div class="flex items-center justify-between">
            <h2 class="font-display text-lg font-bold text-brown">Vendor & Portofolio</h2>
            <span class="badge badge-gold">{{ $vendors['active_vendors'] }} Vendor Aktif</span>
        </div>
        <p class="text-xs text-brown-light">Terlibat Event: {{ $vendors['vendors_used_count'] }} · Portofolio Published: {{ $vendors['published_portfolios'] }}</p>
        <p class="text-xs font-semibold text-gold-dark pt-1">Buka Frekuensi Vendor &rarr;</p>
    </a>

    <a href="{{ route('reports.activities', request()->query()) }}" class="card-luxury hover:shadow-luxury transition space-y-2">
        <div class="flex items-center justify-between">
            <h2 class="font-display text-lg font-bold text-brown">Aktivitas Sistem</h2>
            <span class="badge badge-gold">Audit Trail</span>
        </div>
        <p class="text-xs text-brown-light">Gabungan log audit sistem, histori status booking, dan aktivitas operasional event.</p>
        <p class="text-xs font-semibold text-gold-dark pt-1">Buka Log Aktivitas &rarr;</p>
    </a>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Dashboard Customer')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="page-title">Dashboard Saya</h1>
        <p class="page-subtitle">Selamat datang, {{ Auth::user()->name }}. Pantau booking, invoice, pembayaran, dan Wedding Journey Anda.</p>
    </div>
    <div class="flex flex-wrap gap-2 shrink-0">
        <a href="{{ route('portfolios.gallery') }}" class="btn-secondary">Galeri Portofolio</a>
        <a href="{{ route('packages.catalog') }}" class="btn-primary">Jelajahi Katalog Paket</a>
    </div>
</div>

<x-period-filter-bar :action="route('customer.dashboard')" :period="$period" />

{{-- Customer Own Metrics (Section F) --}}
<div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5 mb-8">
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Booking</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Booking Pending</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $stats['pending'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Booking Disetujui</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $stats['confirmed'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Booking Ditolak</p>
        <p class="mt-1 font-display text-2xl font-bold text-red-700">{{ $stats['rejected'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Invoice Aktif</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total_invoices'] }}</p>
    </div>

    <div class="card p-4">
        <p class="text-xs text-brown-light">Invoice Belum Dibayar</p>
        <p class="mt-1 font-display text-2xl font-bold text-red-700">{{ $stats['unpaid_invoices'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Sebagian Dibayar</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $stats['partial_invoices'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Invoice Lunas</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $stats['paid_invoices'] }}</p>
    </div>
    <div class="card-luxury p-4">
        <p class="text-xs text-brown-light">Pembayaran Terverifikasi</p>
        <p class="mt-1 font-display text-lg font-bold text-green-700">Rp {{ number_format((float) $stats['total_paid'], 0, ',', '.') }}</p>
    </div>
    <div class="card-luxury p-4">
        <p class="text-xs text-brown-light">Sisa Tagihan</p>
        <p class="mt-1 font-display text-lg font-bold text-gold-dark">Rp {{ number_format((float) $stats['remaining_balance'], 0, ',', '.') }}</p>
    </div>
</div>

{{-- Customer Wedding Journey Highlights --}}
@if ($events->isNotEmpty())
    <div class="mb-8 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-display text-xl font-bold text-brown">Wedding Journey Saya</h2>
            <a href="{{ route('customer.journey.index') }}" class="text-sm text-gold-dark hover:underline">Buka Halaman Wedding Journey &rarr;</a>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach ($events as $ev)
                @php
                    $planners = $ev->eventStaff->map(fn ($es) => $es->staff?->name)->filter()->implode(', ');
                @endphp
                <div class="card-luxury space-y-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="font-display text-lg font-bold text-brown">{{ $ev->event_name }}</h3>
                            <p class="text-xs text-brown-light">
                                {{ $ev->start_date?->translatedFormat('d M Y') }} · {{ $ev->venue ?: 'Lokasi dalam konfirmasi' }}
                            </p>
                            <p class="text-xs text-gold-dark mt-1">
                                Wedding Planner: {{ $planners ?: 'Menunggu penugasan tim' }}
                            </p>
                        </div>
                        <span class="badge badge-gold">{{ $ev->statusLabel() }}</span>
                    </div>

                    <div>
                        <div class="flex justify-between text-xs mb-1">
                            <span class="text-brown-light">Progres Persiapan</span>
                            <span class="font-semibold text-brown">{{ $ev->progress }}%</span>
                        </div>
                        <div class="h-2.5 w-full rounded-full bg-champagne/40 overflow-hidden">
                            <div class="h-full rounded-full bg-gold" style="width: {{ $ev->progress }}%;"></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-center text-xs">
                        <div class="rounded-lg bg-white/80 p-2 border border-champagne/40">
                            <p class="font-bold text-brown">{{ $ev->checklistItems->count() }}</p>
                            <p class="text-brown-light">Checklist Publik</p>
                        </div>
                        <div class="rounded-lg bg-white/80 p-2 border border-champagne/40">
                            <p class="font-bold text-brown">{{ $ev->timelines->count() }}</p>
                            <p class="text-brown-light">Timeline Publik</p>
                        </div>
                        <div class="rounded-lg bg-white/80 p-2 border border-champagne/40">
                            <p class="font-bold text-brown">{{ $ev->rundowns->count() }}</p>
                            <p class="text-brown-light">Rundown Siap</p>
                        </div>
                    </div>

                    <a href="{{ route('customer.journey.show', $ev) }}" class="btn-secondary w-full text-center text-xs">
                        Lihat Detail Persiapan, Timeline & Rundown
                    </a>
                </div>
            @endforeach
        </div>
    </div>
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        <div class="card">
            <div class="flex items-center justify-between border-b border-champagne/40 pb-3 mb-4">
                <h2 class="font-display text-lg font-semibold text-brown">Booking Saya Terbaru</h2>
                <a href="{{ route('customer.bookings.index') }}" class="text-sm text-gold-dark hover:underline">Lihat Semua</a>
            </div>
            @if ($recentBookings->isEmpty())
                <p class="text-sm text-brown-light">Anda belum memiliki pengajuan booking.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="table-luxury w-full">
                        <thead>
                            <tr><th>Kode</th><th>Paket</th><th>Tanggal Acara</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody>
                            @foreach ($recentBookings as $booking)
                                <tr>
                                    <td class="font-semibold">{{ $booking->booking_code }}</td>
                                    <td>{{ $booking->package_name_snapshot }}</td>
                                    <td>{{ $booking->event_date->translatedFormat('d M Y') }}</td>
                                    <td><span class="badge badge-gold">{{ $booking->statusLabel() }}</span></td>
                                    <td><a href="{{ route('customer.bookings.show', $booking) }}" class="text-xs text-gold-dark hover:underline">Detail</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <div class="card">
                <div class="flex items-center justify-between border-b border-champagne/40 pb-2 mb-3">
                    <h2 class="font-display text-base font-semibold text-brown">Invoice Terbaru</h2>
                    <a href="{{ route('customer.invoices.index') }}" class="text-xs text-gold-dark hover:underline">Semua</a>
                </div>
                @if ($recentInvoices->isEmpty())
                    <p class="text-xs text-brown-light">Belum ada invoice.</p>
                @else
                    <ul class="space-y-2 text-xs">
                        @foreach ($recentInvoices as $inv)
                            <li class="flex items-center justify-between border-b border-champagne/30 pb-2 last:border-none">
                                <div>
                                    <a href="{{ route('customer.invoices.show', $inv) }}" class="font-semibold text-brown hover:underline">{{ $inv->invoice_number }}</a>
                                    <p class="text-brown-light">Sisa: Rp {{ number_format((float) $inv->remainingAmount(), 0, ',', '.') }}</p>
                                </div>
                                <span class="badge badge-gold">{{ $inv->statusLabel() }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="card">
                <div class="flex items-center justify-between border-b border-champagne/40 pb-2 mb-3">
                    <h2 class="font-display text-base font-semibold text-brown">Riwayat Pembayaran</h2>
                    <a href="{{ route('customer.payments.index') }}" class="text-xs text-gold-dark hover:underline">Semua</a>
                </div>
                @if ($recentPayments->isEmpty())
                    <p class="text-xs text-brown-light">Belum ada pembayaran.</p>
                @else
                    <ul class="space-y-2 text-xs">
                        @foreach ($recentPayments as $pay)
                            <li class="flex items-center justify-between border-b border-champagne/30 pb-2 last:border-none">
                                <div>
                                    <a href="{{ route('customer.payments.show', $pay) }}" class="font-semibold text-brown hover:underline">{{ $pay->payment_code }}</a>
                                    <p class="text-brown-light">Rp {{ number_format((float) $pay->amount, 0, ',', '.') }}</p>
                                </div>
                                <span class="badge badge-gold">{{ ucfirst($pay->status) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>

    <div class="card h-fit">
        <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-3 mb-4">Notifikasi Terbaru</h2>
        @if ($notifications->isEmpty())
            <p class="text-sm text-brown-light">Belum ada notifikasi.</p>
        @else
            <ul class="space-y-3 text-xs">
                @foreach ($notifications as $notification)
                    <li class="rounded-lg border border-champagne/40 bg-ivory/60 p-3">
                        <p class="text-brown">{{ $notification->data['message'] ?? 'Pembaruan akun Anda.' }}</p>
                        <p class="text-[11px] text-brown-light mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection

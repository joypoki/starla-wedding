@extends('layouts.app')

@section('title', 'Manajemen Booking')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <span>Dashboard</span> / <span class="text-brown font-medium">Manajemen Booking</span>
        </nav>
        <h1 class="page-title">
            {{ Auth::user()->isWeddingPlanner() ? 'Booking yang Ditugaskan' : 'Manajemen Booking' }}
        </h1>
        <p class="page-subtitle">
            {{ Auth::user()->isWeddingPlanner()
                ? 'Daftar acara wedding yang menjadi tanggung jawab penugasan Anda (hanya baca).'
                : 'Verifikasi, setujui, tolak, dan pantau seluruh pengajuan pemesanan paket wedding.' }}
        </p>
    </div>
</div>

@if (session('status'))
    <div class="mb-6 rounded-xl border border-champagne bg-champagne/20 px-4 py-3 text-sm text-brown">
        {{ session('status') }}
    </div>
@endif

@if (session('error'))
    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        {{ session('error') }}
    </div>
@endif

{{-- Ringkasan Statistik --}}
<div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5 mb-6">
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Booking</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Booking Baru (Pending)</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $stats['pending'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Disetujui (Approved)</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $stats['confirmed'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Ditolak (Rejected)</p>
        <p class="mt-1 font-display text-2xl font-bold text-red-700">{{ $stats['rejected'] }}</p>
    </div>
    <div class="card p-4 col-span-2 sm:col-span-1">
        <p class="text-xs text-brown-light">Dibatalkan (Cancelled)</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown-light">{{ $stats['cancelled'] }}</p>
    </div>
</div>

{{-- Filter --}}
<div class="card mb-6">
    <form method="GET" action="{{ route('bookings.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
        <input type="text"
               name="search"
               value="{{ $search }}"
               placeholder="Cari kode, customer, lokasi..."
               class="form-input lg:col-span-2">

        <select name="status" class="form-input">
            <option value="">Semua Status</option>
            @foreach (\App\Models\Booking::statusLabels() as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
            @endforeach
        </select>

        <select name="package_id" class="form-input">
            <option value="">Semua Paket</option>
            @foreach ($packages as $pkg)
                <option value="{{ $pkg->id }}" @selected((string) $packageId === (string) $pkg->id)>{{ $pkg->name }}</option>
            @endforeach
        </select>

        <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-input" title="Tanggal Acara Dari">
        <input type="date" name="date_to" value="{{ $dateTo }}" class="form-input" title="Tanggal Acara Sampai">

        <div class="flex gap-2 sm:col-span-2 lg:col-span-6">
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('bookings.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</div>

{{-- Table --}}
<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[920px]">
        <thead>
            <tr>
                <th>Kode Booking</th>
                <th>Customer</th>
                <th>Paket (Snapshot)</th>
                <th>Tanggal Acara</th>
                <th>Lokasi</th>
                <th>Harga Snapshot</th>
                <th>Status</th>
                <th>Tgl Pengajuan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookings as $booking)
                <tr>
                    <td class="font-semibold text-brown whitespace-nowrap">{{ $booking->booking_code }}</td>
                    <td>
                        @if (Auth::user()->isSuperAdmin() || Auth::user()->isAdmin())
                            <p class="font-medium text-brown">{{ $booking->customer?->user?->name ?? '—' }}</p>
                            <p class="text-xs text-brown-light">{{ $booking->customer?->user?->email ?? '' }}</p>
                        @else
                            <p class="font-medium text-brown">{{ $booking->partner_name ?: 'Acara Wedding' }}</p>
                        @endif
                    </td>
                    <td>{{ $booking->package_name_snapshot }}</td>
                    <td class="whitespace-nowrap">{{ $booking->event_date->translatedFormat('d M Y') }}</td>
                    <td class="max-w-[180px] truncate">{{ $booking->event_location }}</td>
                    <td class="font-medium whitespace-nowrap">Rp {{ number_format((float) $booking->package_price_snapshot, 0, ',', '.') }}</td>
                    <td>
                        @php
                            $badgeClass = match ($booking->status) {
                                \App\Models\Booking::STATUS_CONFIRMED => 'badge-success',
                                \App\Models\Booking::STATUS_PENDING   => 'badge-warning',
                                \App\Models\Booking::STATUS_REJECTED  => 'badge-danger',
                                \App\Models\Booking::STATUS_CANCELLED => 'bg-gray-100 text-gray-700',
                                default                               => 'badge-info',
                            };
                        @endphp
                        <span class="badge {{ $badgeClass }}">{{ $booking->statusLabel() }}</span>
                    </td>
                    <td class="whitespace-nowrap text-xs text-brown-light">{{ $booking->created_at->translatedFormat('d M Y H:i') }}</td>
                    <td>
                        <a href="{{ route('bookings.show', $booking) }}" class="text-sm font-medium text-gold-dark hover:underline">Detail</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="py-10 text-center text-brown-light">
                        {{ Auth::user()->isWeddingPlanner()
                            ? 'Belum ada acara wedding yang ditugaskan kepada Anda.'
                            : 'Belum ada data pengajuan booking.' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $bookings->links() }}
</div>
@endsection

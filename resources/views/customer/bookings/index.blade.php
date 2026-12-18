@extends('layouts.app')

@section('title', 'Booking Saya')

@section('content')
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="page-title">Booking Saya</h1>
        <p class="page-subtitle">Pantau pengajuan, status verifikasi, dan riwayat pemesanan paket pernikahan Anda.</p>
    </div>
    <a href="{{ route('packages.catalog') }}" class="btn-primary shrink-0">Jelajahi Katalog Paket</a>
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

{{-- Ringkasan Statistik Customer --}}
<div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5 mb-6">
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Booking</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Menunggu Verifikasi</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $stats['pending'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Disetujui</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $stats['confirmed'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Ditolak</p>
        <p class="mt-1 font-display text-2xl font-bold text-red-700">{{ $stats['rejected'] }}</p>
    </div>
    <div class="card p-4 col-span-2 sm:col-span-1">
        <p class="text-xs text-brown-light">Dibatalkan</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown-light">{{ $stats['cancelled'] }}</p>
    </div>
</div>

{{-- Filter Status --}}
<div class="card mb-6">
    <form method="GET" action="{{ route('customer.bookings.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <select name="status" class="form-input sm:w-64">
            <option value="">Semua Status</option>
            @foreach (\App\Models\Booking::statusLabels() as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('customer.bookings.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</div>

{{-- Daftar Booking --}}
<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[700px]">
        <thead>
            <tr>
                <th>Kode Booking</th>
                <th>Paket</th>
                <th>Tanggal Acara</th>
                <th>Lokasi</th>
                <th>Harga Snapshot</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookings as $item)
                <tr>
                    <td class="font-semibold text-brown whitespace-nowrap">{{ $item->booking_code }}</td>
                    <td>{{ $item->package_name_snapshot }}</td>
                    <td class="whitespace-nowrap">{{ $item->event_date->translatedFormat('d M Y') }}</td>
                    <td class="max-w-xs truncate">{{ $item->event_location }}</td>
                    <td class="font-medium whitespace-nowrap">Rp {{ number_format((float) $item->package_price_snapshot, 0, ',', '.') }}</td>
                    <td>
                        @php
                            $badgeClass = match ($item->status) {
                                \App\Models\Booking::STATUS_CONFIRMED => 'badge-success',
                                \App\Models\Booking::STATUS_PENDING   => 'badge-warning',
                                \App\Models\Booking::STATUS_REJECTED  => 'badge-danger',
                                \App\Models\Booking::STATUS_CANCELLED => 'bg-gray-100 text-gray-700',
                                default                               => 'badge-info',
                            };
                        @endphp
                        <span class="badge {{ $badgeClass }}">{{ $item->statusLabel() }}</span>
                    </td>
                    <td>
                        <div class="flex items-center gap-3">
                            <a href="{{ route('customer.bookings.show', $item) }}" class="text-sm text-gold-dark hover:underline">Detail</a>
                            @can('cancel', $item)
                                <form method="POST"
                                      action="{{ route('customer.bookings.cancel', $item) }}"
                                      onsubmit="return confirm('Batalkan pengajuan booking {{ $item->booking_code }}?');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-sm text-red-600 hover:underline">Batalkan</button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="py-10 text-center text-brown-light">
                        Anda belum memiliki riwayat booking. <a href="{{ route('packages.catalog') }}" class="text-gold-dark font-medium underline">Pilih paket wedding sekarang</a>.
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

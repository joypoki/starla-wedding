@extends('layouts.app')

@section('title', 'Laporan Booking')

@section('content')
<div class="mb-6">
    <h1 class="page-title">Laporan Booking</h1>
    <p class="page-subtitle">Analisis pengajuan, persetujuan, dan nilai snapshot paket tanpa mengubah histori transaksi.</p>
</div>

<x-reports.nav />

<x-period-filter-bar
    :action="route('reports.bookings')"
    :period="$period"
    :exportRoute="route('reports.export', array_merge(['type' => 'bookings'], request()->query()))"
    :printRoute="route('reports.print', array_merge(['type' => 'bookings'], request()->query()))">
    <div>
        <label class="form-label text-xs">Dasar Tanggal</label>
        <select name="date_basis" class="form-input text-sm">
            <option value="created_at" @selected($dateBasis === 'created_at')>Tanggal Pengajuan</option>
            <option value="event_date" @selected($dateBasis === 'event_date')>Tanggal Acara</option>
        </select>
    </div>

    <div>
        <label class="form-label text-xs">Status Booking</label>
        <select name="status" class="form-input text-sm">
            <option value="">Semua Status</option>
            @foreach (\App\Models\Booking::statusLabels() as $st => $label)
                <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="form-label text-xs">Paket</label>
        <select name="package_id" class="form-input text-sm">
            <option value="">Semua Paket</option>
            @foreach ($packages as $pkg)
                <option value="{{ $pkg->id }}" @selected((string) ($filters['package_id'] ?? '') === (string) $pkg->id)>{{ $pkg->name }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="form-label text-xs">Customer</label>
        <select name="customer_id" class="form-input text-sm">
            <option value="">Semua Customer</option>
            @foreach ($customers as $cust)
                <option value="{{ $cust->id }}" @selected((string) ($filters['customer_id'] ?? '') === (string) $cust->id)>{{ $cust->user?->name ?? 'Customer #' . $cust->id }}</option>
            @endforeach
        </select>
    </div>
</x-period-filter-bar>

<div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6 mb-6">
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Booking</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Pending</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $stats['pending'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Confirmed</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $stats['confirmed'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Rejected</p>
        <p class="mt-1 font-display text-2xl font-bold text-red-700">{{ $stats['rejected'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Cancelled</p>
        <p class="mt-1 font-display text-2xl font-bold text-gray-600">{{ $stats['cancelled'] }}</p>
    </div>
    <div class="card-luxury p-4">
        <p class="text-xs text-brown-light">Rasio Persetujuan*</p>
        <p class="mt-1 font-display text-2xl font-bold text-gold-dark">{{ $stats['approval_rate_decided'] }}%</p>
    </div>
</div>

<div class="mb-6 rounded-xl border border-champagne/60 bg-ivory px-4 py-3 text-xs text-brown-light">
    <strong class="text-brown">*Catatan Definisi Metrik:</strong>
    Rasio Persetujuan dihitung sebagai <code class="text-brown">Confirmed / (Confirmed + Rejected)</code> ({{ $stats['confirmed'] }} dari {{ $stats['confirmed'] + $stats['rejected'] }} keputusan final); booking berstatus <em>Cancelled</em> tidak dihitung sebagai booking berhasil.
    Nilai snapshot booking confirmed pada periode ini sebesar <strong class="text-brown">Rp {{ number_format((float) $stats['confirmed_snapshot_total'], 0, ',', '.') }}</strong> bukan merupakan pendapatan kas sebelum pembayaran diverifikasi.
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3 mb-8">
    <x-charts.line-chart title="Tren Booking per Bulan" :subtitle="'Dasar: ' . $dateBasis . ' | ' . $period['label']" :items="$charts['trend']" />
    <x-charts.donut-chart title="Distribusi Status Booking" :subtitle="'Periode: ' . $period['label']" :items="$charts['status']" />
    <x-charts.bar-chart title="Paket Paling Sering Dipesan" :subtitle="'Berdasarkan snapshot historis'" :items="$charts['by_package']" unit="booking" />
</div>

<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[920px]">
        <thead>
            <tr>
                <th>Kode Booking</th>
                <th>Customer</th>
                <th>Paket (Snapshot)</th>
                <th>Tgl Pengajuan</th>
                <th>Tgl Acara</th>
                <th>Lokasi</th>
                <th>Tamu</th>
                <th>Nilai Snapshot</th>
                <th>Status</th>
                <th>Tgl Review</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookings as $b)
                <tr>
                    <td class="font-semibold"><a href="{{ route('bookings.show', $b) }}" class="text-gold-dark hover:underline">{{ $b->booking_code }}</a></td>
                    <td>{{ $b->customer?->user?->name ?? '—' }}</td>
                    <td>{{ $b->package_name_snapshot ?: ($b->package?->name ?? '—') }}</td>
                    <td class="whitespace-nowrap text-xs">{{ $b->created_at?->translatedFormat('d M Y') }}</td>
                    <td class="whitespace-nowrap text-xs">{{ $b->event_date?->translatedFormat('d M Y') }}</td>
                    <td class="text-xs">{{ $b->event_location ?: '—' }}</td>
                    <td>{{ $b->guest_count ?? '—' }}</td>
                    <td class="whitespace-nowrap">Rp {{ number_format((float) ($b->package_price_snapshot ?? $b->total_amount), 0, ',', '.') }}</td>
                    <td><span class="badge badge-gold">{{ $b->statusLabel() }}</span></td>
                    <td class="whitespace-nowrap text-xs">{{ $b->reviewed_at?->translatedFormat('d M Y H:i') ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="py-10 text-center text-brown-light">Tidak ada data booking pada filter yang dipilih.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($bookings->hasPages())
    <div class="mt-6">{{ $bookings->links() }}</div>
@endif
@endsection

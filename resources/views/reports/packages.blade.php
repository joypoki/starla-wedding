@extends('layouts.app')

@section('title', 'Laporan Paket dan Layanan')

@section('content')
<div class="mb-6">
    <h1 class="page-title">Laporan Paket & Layanan</h1>
    <p class="page-subtitle">Frekuensi pemesanan paket dan layanan berbasis snapshot booking historis yang tidak terpengaruh perubahan harga master terbaru.</p>
</div>

<x-reports.nav />

<x-period-filter-bar
    :action="route('reports.packages')"
    :period="$period"
    :exportRoute="route('reports.export', array_merge(['type' => 'packages'], request()->query()))"
    :printRoute="route('reports.print', array_merge(['type' => 'packages'], request()->query()))" />

<div class="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-7 mb-6">
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Paket</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total_packages'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Paket Aktif</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $stats['active_packages'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Paket Draft</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $stats['draft_packages'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Paket Nonaktif</p>
        <p class="mt-1 font-display text-2xl font-bold text-gray-600">{{ $stats['inactive_packages'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Layanan</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total_services'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Layanan Aktif</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $stats['active_services'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Layanan Nonaktif</p>
        <p class="mt-1 font-display text-2xl font-bold text-gray-600">{{ $stats['inactive_services'] }}</p>
    </div>
</div>

<div class="mb-6 rounded-xl border border-champagne/60 bg-ivory px-4 py-3 text-xs text-brown-light">
    <strong class="text-brown">Catatan Metodologi:</strong> Frekuensi pemesanan dan nilai nominal di bawah berasal dari kolom snapshot booking (<code class="text-brown">package_name_snapshot</code>, <code class="text-brown">package_price_snapshot</code>, dan <code class="text-brown">booking_items</code>) di luar booking yang dibatalkan/ditolak. Nilai booking snapshot bukan merupakan pendapatan kas terverifikasi, dan banyaknya booking tidak otomatis menentukan paket paling menguntungkan tanpa perhitungan biaya operasional.
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-2 mb-8">
    <x-charts.bar-chart title="Perbandingan Booking per Paket" :subtitle="'Sumber: bookings snapshot | ' . $period['label']" :items="$charts['package_comparison']" unit="booking" />
    <x-charts.bar-chart title="Layanan Paling Sering Masuk Booking" :subtitle="'Sumber: booking_items kuantitas'" :items="$charts['top_services']" unit="item" />
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="card overflow-x-auto p-0">
        <div class="p-4 border-b border-champagne/40">
            <h2 class="font-display text-base font-semibold text-brown">Peringkat Pemesanan Paket (Snapshot)</h2>
        </div>
        <table class="table-luxury w-full">
            <thead>
                <tr><th>Nama Paket</th><th>Pengajuan Valid</th><th>Confirmed</th><th>Nilai Snapshot Booking</th></tr>
            </thead>
            <tbody>
                @forelse ($packageRankings as $pkg)
                    <tr>
                        <td class="font-semibold">{{ $pkg['package_name'] }}</td>
                        <td>{{ $pkg['booking_count'] }}</td>
                        <td>{{ $pkg['confirmed_count'] }}</td>
                        <td class="whitespace-nowrap">Rp {{ number_format((float) $pkg['snapshot_value'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-8 text-center text-brown-light">Belum ada data pemesanan paket pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card overflow-x-auto p-0">
        <div class="p-4 border-b border-champagne/40">
            <h2 class="font-display text-base font-semibold text-brown">Frekuensi Layanan dalam Booking</h2>
        </div>
        <table class="table-luxury w-full">
            <thead>
                <tr><th>Nama Layanan</th><th>Jumlah Booking</th><th>Total Kuantitas</th></tr>
            </thead>
            <tbody>
                @forelse ($serviceUsage as $srv)
                    <tr>
                        <td class="font-semibold">{{ $srv['service_name'] }}</td>
                        <td>{{ $srv['booking_count'] }}</td>
                        <td>{{ $srv['total_quantity'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-8 text-center text-brown-light">Belum ada data item layanan pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

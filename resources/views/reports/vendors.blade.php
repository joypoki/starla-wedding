@extends('layouts.app')

@section('title', 'Laporan Vendor dan Portofolio')

@section('content')
<div class="mb-6">
    <h1 class="page-title">Laporan Vendor & Portofolio</h1>
    <p class="page-subtitle">Ringkasan ketersediaan vendor, status portofolio, dan frekuensi keterlibatan vendor pada event (termasuk snapshot historis).</p>
</div>

<x-reports.nav />

<x-period-filter-bar
    :action="route('reports.vendors')"
    :period="$period"
    :exportRoute="route('reports.export', array_merge(['type' => 'vendors'], request()->query()))"
    :printRoute="route('reports.print', array_merge(['type' => 'vendors'], request()->query()))" />

<div class="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-5 mb-6">
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Vendor Master</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total_vendors'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Vendor Aktif / Nonaktif</p>
        <p class="mt-1 font-display text-xl font-bold text-green-700">{{ $stats['active_vendors'] }} <span class="text-sm text-amber-700">/ {{ $stats['inactive_vendors'] }}</span></p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Pernah Ditugaskan ke Event</p>
        <p class="mt-1 font-display text-2xl font-bold text-gold-dark">{{ $stats['vendors_used_count'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Portofolio (Pub / Draft)</p>
        <p class="mt-1 font-display text-xl font-bold text-brown">{{ $stats['total_portfolios'] }} <span class="text-xs text-brown-light">({{ $stats['published_portfolios'] }}/{{ $stats['draft_portfolios'] }})</span></p>
    </div>
    <div class="card p-4 col-span-2 sm:col-span-1">
        <p class="text-xs text-brown-light">Portofolio Aktif / Nonaktif</p>
        <p class="mt-1 font-display text-xl font-bold text-emerald-700">{{ $stats['active_portfolios'] }} <span class="text-sm text-gray-500">/ {{ $stats['inactive_portfolios'] }}</span></p>
    </div>
</div>

<div class="mb-6 rounded-xl border border-champagne/60 bg-ivory px-4 py-3 text-xs text-brown-light">
    <strong class="text-brown">Catatan Analisis:</strong> Peringkat di bawah menunjukkan <strong>frekuensi penugasan vendor pada event nyata</strong> berdasarkan relasi <code class="text-brown">event_vendors</code> dan snapshot historis (termasuk vendor yang sudah dinonaktifkan atau di-soft delete), bukan penilaian kualitas atau rating vendor.
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-2 mb-8">
    <x-charts.bar-chart title="Vendor Paling Sering Digunakan (Frekuensi Event)" :subtitle="'Periode event: ' . $period['label']" :items="$charts['top_vendors']" unit="event" />
    <x-charts.bar-chart title="Kategori Vendor Paling Banyak Digunakan" :subtitle="'Periode event: ' . $period['label']" :items="$charts['top_categories']" unit="event" />
</div>

<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[680px]">
        <thead>
            <tr>
                <th>Nama Vendor (Snapshot / Master)</th>
                <th>Kategori</th>
                <th>Status Saat Ini</th>
                <th>Frekuensi Penugasan Event</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($vendorUsage as $row)
                <tr>
                    <td class="font-semibold text-brown">{{ $row['vendor_name'] }}</td>
                    <td><span class="badge badge-gold">{{ $row['category'] }}</span></td>
                    <td>
                        @if ($row['is_deleted'])
                            <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-600">Diarsipkan (Soft Delete)</span>
                        @elseif ($row['status'] === 'active')
                            <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs text-green-800">Aktif</span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs text-amber-800">Nonaktif</span>
                        @endif
                    </td>
                    <td class="font-semibold text-gold-dark">{{ $row['usage_count'] }} event</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-10 text-center text-brown-light">Belum ada penggunaan vendor pada event di periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Laporan Event & Wedding Journey')

@section('content')
<div class="mb-6">
    <h1 class="page-title">{{ $isPlanner ? 'Laporan Event Tugas Saya' : 'Laporan Event & Wedding Journey' }}</h1>
    <p class="page-subtitle">Pemantauan status persiapan dan penyelesaian checklist aktual per event tanpa manipulasi progres manual.</p>
</div>

<x-reports.nav />

<x-period-filter-bar
    :action="route('reports.events')"
    :period="$period"
    :exportRoute="route('reports.export', array_merge(['type' => 'events'], request()->query()))"
    :printRoute="route('reports.print', array_merge(['type' => 'events'], request()->query()))">
    <div>
        <label class="form-label text-xs">Status Event</label>
        <select name="status" class="form-input text-sm">
            <option value="">Semua Status</option>
            @foreach (\App\Models\Event::statusLabels() as $st => $label)
                <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
</x-period-filter-bar>

<div class="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-8 mb-8">
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Event</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Planning</p>
        <p class="mt-1 font-display text-2xl font-bold text-gold-dark">{{ $stats['planning'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Preparation</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $stats['preparation'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Ready</p>
        <p class="mt-1 font-display text-2xl font-bold text-blue-700">{{ $stats['ready'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Ongoing</p>
        <p class="mt-1 font-display text-2xl font-bold text-purple-700">{{ $stats['ongoing'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Completed</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $stats['completed'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Cancelled</p>
        <p class="mt-1 font-display text-2xl font-bold text-gray-600">{{ $stats['cancelled'] }}</p>
    </div>
    <div class="card-luxury p-4">
        <p class="text-xs text-brown-light">Rata-rata Progres</p>
        <p class="mt-1 font-display text-2xl font-bold text-gold-dark">{{ $stats['avg_progress'] }}%</p>
    </div>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-2 mb-8">
    <x-charts.donut-chart title="Distribusi Status Event" :subtitle="'Periode: ' . $period['label']" :items="$charts['status']" />
    <x-charts.donut-chart title="Penyelesaian Checklist Keseluruhan" :subtitle="'Total item: ' . $stats['total_checklist']" :items="$charts['checklist_completion']" />
    <x-charts.line-chart title="Tren Event Berdasarkan Tanggal Acara" :subtitle="'Periode: ' . $period['label']" :items="$charts['trend']" />
    <x-charts.bar-chart title="Progres Persiapan Aktual per Event" :subtitle="'Dihitung dari completed / total checklist'" :items="$charts['progress']" unit="%" />
</div>

<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[920px]">
        <thead>
            <tr>
                <th>Event</th>
                <th>Booking</th>
                <th>Customer</th>
                <th>Tgl Acara</th>
                <th>Planner</th>
                <th>Status</th>
                <th>Checklist (Selesai / Total)</th>
                <th>Progres Aktual</th>
                <th>Timeline & Vendor</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $r)
                @php $ev = $r['event']; @endphp
                <tr>
                    <td class="font-semibold"><a href="{{ route('events.show', $ev) }}" class="text-gold-dark hover:underline">{{ $ev->event_name }}</a></td>
                    <td class="text-xs">{{ $ev->booking?->booking_code ?? '—' }}</td>
                    <td>{{ $ev->booking?->customer?->user?->name ?? '—' }}</td>
                    <td class="text-xs whitespace-nowrap">{{ $ev->start_date?->translatedFormat('d M Y') }}</td>
                    <td class="text-xs">{{ $r['planners'] }}</td>
                    <td><span class="badge badge-gold">{{ $ev->statusLabel() }}</span></td>
                    <td class="text-xs">
                        {{ $r['completed_checklist'] }} / {{ $r['total_checklist'] }}
                        <span class="text-brown-light">(Sisa: {{ $r['pending_checklist'] }})</span>
                    </td>
                    <td>
                        <div class="flex items-center gap-2">
                            <div class="h-2 w-16 rounded-full bg-champagne/40 overflow-hidden">
                                <div class="h-full bg-gold" style="width: {{ $r['actual_progress'] }}%;"></div>
                            </div>
                            <span class="text-xs font-semibold">{{ $r['actual_progress'] }}%</span>
                        </div>
                    </td>
                    <td class="text-xs text-brown-light">
                        {{ $r['timeline_count'] }} milestone · {{ $r['vendor_count'] }} vendor
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="py-10 text-center text-brown-light">Belum ada data event pada periode yang dipilih.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

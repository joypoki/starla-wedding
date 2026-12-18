@extends('layouts.app')

@section('title', 'Dashboard Wedding Planner')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="page-title">Dashboard Wedding Planner</h1>
        <p class="page-subtitle">Selamat datang, {{ Auth::user()->name }}. Pantau event dan agenda operasional yang ditugaskan kepada Anda.</p>
    </div>
    <div class="flex flex-wrap gap-2 shrink-0">
        <a href="{{ route('reports.events', request()->query()) }}" class="btn-secondary">Laporan Event Saya</a>
        <a href="{{ route('events.index') }}" class="btn-primary">Kelola Event Saya</a>
    </div>
</div>

<x-period-filter-bar :action="route('wedding-planner.dashboard')" :period="$period" />

{{-- Strictly Assignment-Scoped Planner Metrics (Section E) --}}
<div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5 mb-8">
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Event Ditugaskan</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $plannerStats['total_events'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Sedang Dipersiapkan</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $plannerStats['preparation_events'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Event Siap</p>
        <p class="mt-1 font-display text-2xl font-bold text-blue-700">{{ $plannerStats['ready_events'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Event Mendatang</p>
        <p class="mt-1 font-display text-2xl font-bold text-gold-dark">{{ $plannerStats['upcoming_events'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Event Selesai</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $plannerStats['completed_events'] }}</p>
    </div>

    <div class="card p-4">
        <p class="text-xs text-brown-light">Checklist Selesai</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $plannerStats['checklist_completed'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Checklist Pending</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $plannerStats['checklist_pending'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Deadline 7 Hari</p>
        <p class="mt-1 font-display text-2xl font-bold text-gold-dark">{{ $plannerStats['upcoming_deadlines'] }}</p>
    </div>
    <div class="card p-4 col-span-2 sm:col-span-1 lg:col-span-2">
        <p class="text-xs text-brown-light">Pekerjaan Terlambat</p>
        <p class="mt-1 font-display text-2xl font-bold text-red-700">{{ $plannerStats['overdue_tasks'] }}</p>
    </div>
</div>

{{-- Planner Charts --}}
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3 mb-8">
    <x-charts.bar-chart
        title="Progres Checklist per Event"
        :subtitle="'Dihitung aktual dari checklist event Anda'"
        :items="$charts['event_progress']"
        unit="%"
    />
    <x-charts.donut-chart
        title="Tugas Checklist per Status"
        :subtitle="'Seluruh event yang ditugaskan'"
        :items="$charts['checklist_status']"
    />
    <x-charts.bar-chart
        title="Distribusi Jadwal Event"
        :subtitle="'Periode: ' . $period['label']"
        :items="$charts['event_schedule']"
        unit="event"
    />
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        <div class="card">
            <div class="flex items-center justify-between border-b border-champagne/40 pb-3 mb-4">
                <h2 class="font-display text-lg font-semibold text-brown">Event yang Harus Ditangani</h2>
                <a href="{{ route('events.index') }}" class="text-sm text-gold-dark hover:underline">Lihat Semua</a>
            </div>
            @if ($assignedEvents->isEmpty())
                <p class="text-sm text-brown-light">Belum ada event yang ditugaskan kepada Anda pada periode ini.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="table-luxury w-full">
                        <thead>
                            <tr><th>Event</th><th>Tanggal</th><th>Progres Aktual</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody>
                            @foreach ($assignedEvents as $ev)
                                @php
                                    $clTotal = $ev->checklistItems->count();
                                    $clDone  = $ev->checklistItems->where('status', \App\Models\ChecklistItem::STATUS_COMPLETED)->count();
                                    $clPct   = $clTotal > 0 ? round(($clDone / $clTotal) * 100) : 0;
                                @endphp
                                <tr>
                                    <td class="font-semibold">{{ $ev->event_name }}</td>
                                    <td class="whitespace-nowrap">{{ $ev->start_date?->translatedFormat('d M Y') }}</td>
                                    <td>{{ $clPct }}% ({{ $clDone }}/{{ $clTotal }})</td>
                                    <td><span class="badge badge-gold">{{ $ev->statusLabel() }}</span></td>
                                    <td><a href="{{ route('events.show', $ev) }}" class="text-xs text-gold-dark hover:underline">Kelola</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-3 mb-4">
                Checklist Mendekati Tenggat (7 Hari ke Depan)
            </h2>
            @if ($upcomingDeadlines->isEmpty())
                <p class="text-sm text-brown-light">Tidak ada pekerjaan checklist mendekati tenggat.</p>
            @else
                <ul class="space-y-2.5 text-sm">
                    @foreach ($upcomingDeadlines as $cl)
                        <li class="flex items-center justify-between gap-2 border-b border-champagne/30 pb-2 last:border-none">
                            <div>
                                <p class="font-medium text-brown">{{ $cl->title }}</p>
                                <p class="text-xs text-brown-light">{{ $cl->event?->event_name }} · Target: {{ $cl->due_date?->translatedFormat('d M Y') }}</p>
                            </div>
                            <a href="{{ route('events.show', ['event' => $cl->event_id, 'tab' => 'checklist']) }}" class="text-xs text-gold-dark hover:underline">Buka</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="space-y-6">
        <div class="card">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-3 mb-3">
                Aktivitas Timeline Berikutnya
            </h2>
            @if ($nextTimelines->isEmpty())
                <p class="text-sm text-brown-light">Belum ada aktivitas timeline terjadwal.</p>
            @else
                <ul class="space-y-2.5 text-xs">
                    @foreach ($nextTimelines as $tl)
                        <li class="border-l-2 border-gold pl-2.5">
                            <p class="font-semibold text-brown">{{ $tl->title }}</p>
                            <p class="text-brown-light">{{ $tl->event?->event_name }} · {{ $tl->start_at?->translatedFormat('d M Y H:i') }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="card-luxury">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-3 mb-3">
                Rundown Event Terdekat
            </h2>
            @if ($nearestEvent && $nearestRundown)
                <p class="text-xs font-semibold text-gold-dark mb-2">{{ $nearestEvent->event_name }} — {{ $nearestRundown->title }}</p>
                <ul class="space-y-2 text-xs">
                    @foreach ($nearestRundown->items->take(5) as $item)
                        <li class="flex justify-between gap-2">
                            <span class="font-medium text-brown">{{ $item->activity }}</span>
                            <span class="text-brown-light shrink-0">{{ substr((string) $item->start_time, 0, 5) }}</span>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('events.show', ['event' => $nearestEvent, 'tab' => 'rundown']) }}" class="mt-3 inline-block text-xs text-gold-dark hover:underline">Buka Rundown &rarr;</a>
            @else
                <p class="text-sm text-brown-light">Belum ada rundown pada event aktif.</p>
            @endif
        </div>

        <div class="card">
            <h2 class="font-display text-base font-semibold text-brown border-b border-champagne/40 pb-2 mb-3">Notifikasi Terbaru</h2>
            @if ($notifications->isEmpty())
                <p class="text-xs text-brown-light">Belum ada notifikasi.</p>
            @else
                <ul class="space-y-2 text-xs">
                    @foreach ($notifications as $notif)
                        <li class="rounded-lg bg-ivory/70 p-2.5 border border-champagne/40">
                            <p class="text-brown">{{ $notif->data['message'] ?? 'Pembaruan tugas event.' }}</p>
                            <p class="text-[11px] text-brown-light mt-1">{{ $notif->created_at?->diffForHumans() }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
@endsection

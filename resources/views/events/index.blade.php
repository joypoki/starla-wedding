@extends('layouts.app')

@section('title', Auth::user()->isWeddingPlanner() ? 'Event Saya' : 'Manajemen Event & Wedding Journey')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <span>Dashboard</span> / <span class="text-brown font-medium">Wedding Journey & Event</span>
        </nav>
        <h1 class="page-title">
            {{ Auth::user()->isWeddingPlanner() ? 'Event yang Ditugaskan' : 'Manajemen Event & Wedding Journey' }}
        </h1>
        <p class="page-subtitle">
            {{ Auth::user()->isWeddingPlanner()
                ? 'Kelola checklist, timeline, dan rundown event yang menjadi tanggung jawab Anda.'
                : 'Awasi operasional event, penugasan Wedding Planner, progres checklist, timeline, dan rundown.' }}
        </p>
    </div>

    @can('create', \App\Models\Event::class)
        <a href="{{ route('events.create') }}" class="btn-primary shrink-0">+ Buat Event dari Booking</a>
    @endcan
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

{{-- Ringkasan --}}
<div class="grid grid-cols-2 gap-4 sm:grid-cols-4 mb-6">
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Event</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Event Aktif / Persiapan</p>
        <p class="mt-1 font-display text-2xl font-bold text-gold-dark">{{ $stats['active'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Selesai</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $stats['completed'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Dibatalkan</p>
        <p class="mt-1 font-display text-2xl font-bold text-red-700">{{ $stats['cancelled'] }}</p>
    </div>
</div>

{{-- Filter --}}
<div class="card mb-6">
    <form method="GET" action="{{ route('events.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama event, venue, booking..." class="form-input">

        <select name="status" class="form-input">
            <option value="">Semua Status</option>
            @foreach (\App\Models\Event::statusLabels() as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
            @endforeach
        </select>

        @if ($planners->isNotEmpty())
            <select name="planner_id" class="form-input">
                <option value="">Semua Wedding Planner</option>
                @foreach ($planners as $planner)
                    <option value="{{ $planner->id }}" @selected((string) $plannerId === (string) $planner->id)>{{ $planner->name }}</option>
                @endforeach
            </select>
        @endif

        <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-input" title="Tanggal Mulai Dari">
        <input type="date" name="date_to" value="{{ $dateTo }}" class="form-input" title="Tanggal Mulai Sampai">

        <div class="flex gap-2 sm:col-span-2 lg:col-span-5">
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('events.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[860px]">
        <thead>
            <tr>
                <th>Event</th>
                <th>Booking</th>
                <th>Tanggal Acara</th>
                <th>Venue</th>
                <th>Tim / Planner</th>
                <th>Progres</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($events as $event)
                <tr>
                    <td>
                        <p class="font-semibold text-brown">{{ $event->event_name }}</p>
                        @if (! Auth::user()->isWeddingPlanner())
                            <p class="text-xs text-brown-light">{{ $event->booking?->customer?->user?->name ?? '—' }}</p>
                        @endif
                    </td>
                    <td class="whitespace-nowrap">{{ $event->booking?->booking_code }}</td>
                    <td class="whitespace-nowrap">{{ $event->start_date?->translatedFormat('d M Y') }}</td>
                    <td class="max-w-[180px] truncate">{{ $event->venue ?: '—' }}</td>
                    <td>
                        @forelse ($event->staff as $member)
                            <span class="badge badge-gold mb-1">{{ $member->name }}</span>
                        @empty
                            <span class="text-xs text-brown-light">Belum ditugaskan</span>
                        @endforelse
                    </td>
                    <td class="w-36">
                        <div class="flex items-center gap-2">
                            <div class="h-2 flex-1 rounded-full bg-ivory overflow-hidden border border-champagne/40">
                                <div class="h-full bg-gold" style="width: {{ $event->progress }}%"></div>
                            </div>
                            <span class="text-xs font-semibold">{{ $event->progress }}%</span>
                        </div>
                    </td>
                    <td>
                        <span class="badge {{ $event->status === \App\Models\Event::STATUS_COMPLETED ? 'badge-success' : ($event->status === \App\Models\Event::STATUS_CANCELLED ? 'badge-danger' : 'badge-warning') }}">
                            {{ $event->statusLabel() }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('events.show', $event) }}" class="text-sm font-medium text-gold-dark hover:underline">Kelola</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="py-10 text-center text-brown-light">
                        {{ Auth::user()->isWeddingPlanner() ? 'Belum ada event yang ditugaskan kepada Anda.' : 'Belum ada data event.' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $events->links() }}</div>
@endsection

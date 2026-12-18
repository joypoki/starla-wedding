@extends('layouts.app')

@section('title', $event->event_name)

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('events.index') }}" class="hover:underline">Wedding Journey & Event</a> /
            <span class="text-brown font-medium">{{ $event->event_name }}</span>
        </nav>
        <h1 class="page-title">{{ $event->event_name }}</h1>
        <p class="page-subtitle">
            Booking {{ $event->booking?->booking_code }} ·
            {{ $event->start_date?->translatedFormat('d F Y') }} ·
            {{ $event->venue ?: 'Lokasi belum ditentukan' }}
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <span class="badge {{ $event->status === \App\Models\Event::STATUS_COMPLETED ? 'badge-success' : ($event->status === \App\Models\Event::STATUS_CANCELLED ? 'badge-danger' : 'badge-warning') }}">
            {{ $event->statusLabel() }}
        </span>
        <a href="{{ route('events.index') }}" class="btn-secondary">Kembali</a>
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

@if ($errors->any())
    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

{{-- Progress Bar --}}
<div class="card-luxury mb-6 p-4">
    <div class="flex items-center justify-between text-sm mb-2">
        <span class="font-semibold text-brown">Progres Kesiapan Persiapan Pernikahan</span>
        <span class="font-display font-bold text-gold-dark">{{ $event->progress }}%</span>
    </div>
    <div class="h-3 w-full rounded-full bg-ivory overflow-hidden border border-champagne/50">
        <div class="h-full bg-gold transition-all duration-300" style="width: {{ $event->progress }}%"></div>
    </div>
</div>

{{-- Tab Navigation --}}
<div class="mb-6 border-b border-champagne/50 overflow-x-auto">
    <nav class="flex gap-1 min-w-max">
        @php
            $tabs = [
                'overview'  => 'Overview',
                'team'      => 'Team (' . $event->eventStaff->count() . ')',
                'checklist' => 'Checklist (' . $event->checklistItems->count() . ')',
                'timeline'  => 'Timeline (' . $event->timelines->count() . ')',
                'rundown'   => 'Rundown (' . $event->rundowns->count() . ')',
                'vendors'   => 'Vendors (' . $event->eventVendors->count() . ')',
                'activity'  => 'Activity',
            ];
        @endphp
        @foreach ($tabs as $key => $label)
            <a href="{{ route('events.show', ['event' => $event, 'tab' => $key]) }}"
               class="px-4 py-2.5 text-sm font-medium rounded-t-lg border-b-2 transition-colors {{ $tab === $key ? 'border-gold text-brown bg-white' : 'border-transparent text-brown-light hover:text-brown' }}">
                {{ $label }}
            </a>
        @endforeach
    </nav>
</div>

{{-- Tab Content --}}
@if ($tab === 'overview')
    @include('events.partials.tab-overview')
@elseif ($tab === 'team')
    @include('events.partials.tab-team')
@elseif ($tab === 'checklist')
    @include('events.partials.tab-checklist')
@elseif ($tab === 'timeline')
    @include('events.partials.tab-timeline')
@elseif ($tab === 'rundown')
    @include('events.partials.tab-rundown')
@elseif ($tab === 'vendors')
    @include('events.partials.tab-vendors')
@elseif ($tab === 'activity')
    @include('events.partials.tab-activity')
@endif
@endsection

@extends('layouts.app')

@section('title', $event->event_name . ' — Wedding Journey')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('customer.journey.index') }}" class="hover:underline">Wedding Journey Saya</a> /
            <span class="text-brown font-medium">{{ $event->event_name }}</span>
        </nav>
        <h1 class="page-title">{{ $event->event_name }}</h1>
        <p class="page-subtitle">
            {{ $event->start_date?->translatedFormat('d F Y') }} · {{ $event->venue ?: 'Lokasi belum ditentukan' }}
        </p>
    </div>
    <span class="badge {{ $event->status === \App\Models\Event::STATUS_COMPLETED ? 'badge-success' : ($event->status === \App\Models\Event::STATUS_CANCELLED ? 'badge-danger' : 'badge-warning') }}">
        {{ $event->statusLabel() }}
    </span>
</div>

{{-- Progress Indicator --}}
<div class="card-luxury mb-6 p-5">
    <div class="flex items-center justify-between mb-2">
        <div>
            <p class="text-sm font-semibold text-brown">Progres Persiapan Keseluruhan</p>
            <p class="text-xs text-brown-light">Dihitung berdasarkan tahapan pekerjaan yang telah diselesaikan.</p>
        </div>
        <span class="font-display text-2xl font-bold text-gold-dark">{{ $event->progress }}%</span>
    </div>
    <div class="h-3 w-full rounded-full bg-ivory overflow-hidden border border-champagne/50">
        <div class="h-full bg-gold transition-all duration-300" style="width: {{ $event->progress }}%"></div>
    </div>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        {{-- Checklist untuk Customer --}}
        <div class="card space-y-4">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                Checklist Persiapan
            </h2>
            @forelse ($event->checklistItems as $item)
                <div class="flex items-start justify-between gap-3 rounded-lg border border-champagne/40 bg-ivory/50 p-3 text-sm">
                    <div>
                        <p class="font-medium text-brown">{{ $item->title }}</p>
                        @if ($item->description)
                            <p class="text-xs text-brown-light mt-0.5">{{ $item->description }}</p>
                        @endif
                        @if ($item->due_date)
                            <p class="text-xs text-gold-dark mt-1">Target: {{ $item->due_date->translatedFormat('d M Y') }}</p>
                        @endif
                    </div>
                    <span class="badge {{ $item->status === \App\Models\ChecklistItem::STATUS_COMPLETED ? 'badge-success' : 'badge-warning' }} shrink-0">
                        {{ $item->statusLabel() }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-brown-light">Belum ada checklist yang dibagikan untuk ditampilkan.</p>
            @endforelse
        </div>

        {{-- Timeline Persiapan --}}
        <div class="card space-y-4">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                Timeline Persiapan
            </h2>
            @forelse ($event->timelines as $tl)
                <div class="border-l-2 border-gold pl-4 py-1 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-semibold text-brown">{{ $tl->title }}</p>
                        <span class="badge {{ $tl->status === \App\Models\Timeline::STATUS_COMPLETED ? 'badge-success' : 'badge-warning' }}">
                            {{ \App\Models\Timeline::statusLabels()[$tl->status] ?? $tl->status }}
                        </span>
                    </div>
                    <p class="text-xs text-gold-dark mt-0.5">{{ $tl->start_at?->translatedFormat('d M Y, H:i') }}</p>
                    @if ($tl->description)
                        <p class="text-xs text-brown-light mt-1">{{ $tl->description }}</p>
                    @endif
                </div>
            @empty
                <p class="text-sm text-brown-light">Timeline persiapan akan tampil setelah dipublikasikan oleh tim STARLA.</p>
            @endforelse
        </div>

        {{-- Rundown Dipublikasikan --}}
        <div class="card space-y-4">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                Rundown Hari Pernikahan
            </h2>
            @forelse ($event->rundowns as $rundown)
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-semibold text-brown">{{ $rundown->title }}</h3>
                        <a href="{{ route('customer.journey.rundowns.print', [$event, $rundown]) }}" target="_blank" class="btn-secondary py-1 px-3 text-xs">
                            Cetak Rundown
                        </a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table-luxury w-full">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Kegiatan</th>
                                    <th>Lokasi</th>
                                    <th>PIC</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rundown->items as $item)
                                    <tr>
                                        <td class="whitespace-nowrap font-semibold">
                                            {{ substr((string) $item->start_time, 0, 5) }}
                                            @if ($item->end_time) – {{ substr((string) $item->end_time, 0, 5) }} @endif
                                        </td>
                                        <td>{{ $item->activity }}</td>
                                        <td>{{ $item->location ?: '—' }}</td>
                                        <td>{{ $item->person_in_charge ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <p class="text-sm text-brown-light">Rundown acara sedang disusun dan akan tampil setelah dipublikasikan.</p>
            @endforelse
        </div>
    </div>

    <div class="space-y-6">
        {{-- Wedding Planner --}}
        <div class="card-luxury space-y-3">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                Wedding Planner Anda
            </h2>
            @forelse ($event->eventStaff as $planner)
                <div class="text-sm">
                    <p class="font-semibold text-brown">{{ $planner->staff?->name }}</p>
                    <p class="text-xs text-gold-dark">{{ $planner->assignment ?: 'Wedding Planner' }}</p>
                </div>
            @empty
                <p class="text-xs text-brown-light">Wedding Planner akan segera ditugaskan untuk mendampingi acara Anda.</p>
            @endforelse
        </div>

        {{-- Vendor Acara --}}
        <div class="card space-y-3">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                Vendor Terjadwal
            </h2>
            @forelse ($event->eventVendors as $ev)
                <div class="flex items-start justify-between gap-2 text-sm border-b border-champagne/30 pb-2 last:border-none">
                    <div>
                        <p class="font-medium text-brown">{{ $ev->vendor?->name }}</p>
                        <p class="text-xs text-brown-light">{{ $ev->vendor?->category }}</p>
                    </div>
                    <span class="badge badge-gold">{{ ucfirst($ev->status) }}</span>
                </div>
            @empty
                <p class="text-xs text-brown-light">Belum ada vendor terdaftar pada jadwal acara.</p>
            @endforelse
        </div>

        {{-- Aktivitas Terbaru --}}
        <div class="card space-y-3">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                Pembaruan Terbaru
            </h2>
            <ul class="space-y-2.5 text-xs">
                @forelse ($event->activityLogs as $log)
                    <li class="border-l-2 border-gold pl-2.5">
                        <p class="text-brown">{{ $log->description }}</p>
                        <p class="text-[11px] text-brown-light">{{ $log->created_at->diffForHumans() }}</p>
                    </li>
                @empty
                    <li class="text-brown-light">Belum ada pembaruan terbaru.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection

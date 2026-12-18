@extends('layouts.app')

@section('title', 'Wedding Journey Saya')

@section('content')
<div class="mb-6">
    <h1 class="page-title">Wedding Journey Saya</h1>
    <p class="page-subtitle">Pantau perkembangan persiapan acara, jadwal timeline, vendor, dan rundown hari pernikahan Anda.</p>
</div>

@if ($events->isEmpty())
    <div class="card-luxury py-12 text-center">
        <p class="font-display text-xl font-semibold text-brown">Belum Ada Wedding Journey Aktif</p>
        <p class="mt-2 text-sm text-brown-light">
            Wedding Journey Anda otomatis tersedia setelah pengajuan booking Anda disetujui oleh tim STARLA.
        </p>
        <a href="{{ route('customer.bookings.index') }}" class="btn-primary mt-4">Lihat Booking Saya</a>
    </div>
@else
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        @foreach ($events as $event)
            <article class="card-luxury space-y-4">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs text-brown-light">{{ $event->booking?->booking_code }}</p>
                        <h2 class="font-display text-xl font-bold text-brown">{{ $event->event_name }}</h2>
                    </div>
                    <span class="badge {{ $event->status === \App\Models\Event::STATUS_COMPLETED ? 'badge-success' : ($event->status === \App\Models\Event::STATUS_CANCELLED ? 'badge-danger' : 'badge-warning') }}">
                        {{ $event->statusLabel() }}
                    </span>
                </div>

                <div class="text-sm text-brown-light space-y-1">
                    <p><strong>Tanggal:</strong> {{ $event->start_date?->translatedFormat('d F Y') }}</p>
                    <p><strong>Lokasi:</strong> {{ $event->venue ?: '—' }}</p>
                </div>

                <div>
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-brown-light">Progres Persiapan</span>
                        <span class="font-bold text-gold-dark">{{ $event->progress }}%</span>
                    </div>
                    <div class="h-2.5 w-full rounded-full bg-ivory overflow-hidden border border-champagne/40">
                        <div class="h-full bg-gold" style="width: {{ $event->progress }}%"></div>
                    </div>
                </div>

                <a href="{{ route('customer.journey.show', $event) }}" class="btn-primary w-full">
                    Buka Wedding Journey
                </a>
            </article>
        @endforeach
    </div>
@endif
@endsection

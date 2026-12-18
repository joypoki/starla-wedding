@extends('layouts.app')

@section('title', 'Buat Event dari Booking')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('events.index') }}" class="hover:underline">Manajemen Event</a> /
            <span class="text-brown font-medium">Buat Event</span>
        </nav>
        <h1 class="page-title">Buat Event Operasional</h1>
        <p class="page-subtitle">Pilih booking yang telah disetujui untuk dibuatkan jadwal persiapan pernikahan.</p>
    </div>
    <a href="{{ route('events.index') }}" class="btn-secondary shrink-0">Kembali</a>
</div>

<div class="card max-w-2xl">
    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if ($eligibleBookings->isEmpty())
        <p class="text-sm text-brown-light">
            Semua booking berstatus Disetujui saat ini sudah memiliki event operasional.
        </p>
    @else
        <form method="POST" action="{{ route('events.store') }}" class="space-y-4">
            @csrf
            <div>
                <label for="booking_id" class="form-label">Booking Disetujui</label>
                <select id="booking_id" name="booking_id" class="form-input" required>
                    <option value="">-- Pilih Booking --</option>
                    @foreach ($eligibleBookings as $b)
                        <option value="{{ $b->id }}">
                            {{ $b->booking_code }} — {{ $b->customer?->user?->name }} ({{ $b->event_date->translatedFormat('d M Y') }})
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-primary">Buat Event Operasional</button>
        </form>
    @endif
</div>
@endsection

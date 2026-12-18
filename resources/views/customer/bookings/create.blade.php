@extends('layouts.app')

@section('title', 'Formulir Pemesanan Paket')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('packages.catalog') }}" class="hover:underline">Katalog Paket</a> /
            <a href="{{ route('packages.catalog.show', $package) }}" class="hover:underline">{{ $package->name }}</a> /
            <span class="text-brown font-medium">Formulir Booking</span>
        </nav>
        <h1 class="page-title">Formulir Pengajuan Booking</h1>
        <p class="page-subtitle">Lengkapi detail rencana acara pernikahan Anda untuk paket {{ $package->name }}.</p>
    </div>
    <a href="{{ route('packages.catalog.show', $package) }}" class="btn-secondary shrink-0">Kembali</a>
</div>

@if ($errors->any())
    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        <p class="font-semibold mb-1">Pengajuan belum dapat dilanjutkan:</p>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <form method="POST" action="{{ route('customer.bookings.confirm') }}" class="card space-y-5">
            @csrf
            <input type="hidden" name="package_id" value="{{ $package->id }}">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 border-b border-champagne/40 pb-4">
                <div>
                    <label class="form-label">Nama Pemesan</label>
                    <input type="text" value="{{ Auth::user()->name }}" class="form-input bg-ivory/70" disabled>
                </div>
                <div>
                    <label class="form-label">Email Akun</label>
                    <input type="email" value="{{ Auth::user()->email }}" class="form-input bg-ivory/70" disabled>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="phone" class="form-label">Nomor Telepon / WhatsApp <span class="text-red-500">*</span></label>
                    <input id="phone"
                           name="phone"
                           type="text"
                           value="{{ old('phone', Auth::user()->phone) }}"
                           placeholder="081234567890"
                           class="form-input"
                           required>
                </div>

                <div>
                    <label for="partner_name" class="form-label">Nama Pasangan</label>
                    <input id="partner_name"
                           name="partner_name"
                           type="text"
                           value="{{ old('partner_name') }}"
                           placeholder="Contoh: Andi & Sinta"
                           class="form-input">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="event_date" class="form-label">Tanggal Acara <span class="text-red-500">*</span></label>
                    <input id="event_date"
                           name="event_date"
                           type="date"
                           min="{{ now()->addDay()->format('Y-m-d') }}"
                           value="{{ old('event_date') }}"
                           class="form-input"
                           required>
                </div>

                <div>
                    <label for="event_time" class="form-label">Jam Mulai (Opsional)</label>
                    <input id="event_time"
                           name="event_time"
                           type="time"
                           value="{{ old('event_time') }}"
                           class="form-input">
                </div>

                <div>
                    <label for="guest_count" class="form-label">
                        Perkiraan Jumlah Tamu <span class="text-red-500">*</span>
                    </label>
                    <input id="guest_count"
                           name="guest_count"
                           type="number"
                           min="1"
                           @if ($package->guest_capacity) max="{{ $package->guest_capacity }}" @endif
                           value="{{ old('guest_count', $package->guest_capacity ?? 100) }}"
                           class="form-input"
                           required>
                    @if ($package->guest_capacity)
                        <p class="mt-1 text-xs text-brown-light">Maksimal kapasitas paket: {{ $package->guest_capacity }} orang.</p>
                    @endif
                </div>
            </div>

            <div>
                <label for="event_location" class="form-label">Lokasi / Venue Acara <span class="text-red-500">*</span></label>
                <textarea id="event_location"
                          name="event_location"
                          rows="2"
                          class="form-input"
                          placeholder="Nama gedung/hotel dan alamat lengkap lokasi acara..."
                          required>{{ old('event_location') }}</textarea>
            </div>

            <div>
                <label for="notes" class="form-label">Catatan Tambahan</label>
                <textarea id="notes"
                          name="notes"
                          rows="3"
                          class="form-input"
                          placeholder="Tema warna, permintaan adat/konsep khusus, atau informasi lainnya...">{{ old('notes') }}</textarea>
            </div>

            <div class="flex flex-wrap gap-3 pt-2">
                <button type="submit" class="btn-primary">Lanjutkan ke Konfirmasi</button>
                <a href="{{ route('packages.catalog.show', $package) }}" class="btn-secondary">Batal</a>
            </div>
        </form>
    </div>

    <div>
        <div class="card-luxury space-y-4">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                Ringkasan Paket Dipilih
            </h2>

            @if ($package->image_url)
                <img src="{{ $package->image_url }}" alt="{{ $package->name }}" class="h-40 w-full rounded-lg object-cover border border-champagne/40">
            @endif

            <div>
                <p class="font-display text-xl font-bold text-brown">{{ $package->name }}</p>
                <p class="mt-1 font-display text-lg font-bold text-gold-dark">
                    Rp {{ number_format((float) $package->price, 0, ',', '.') }}
                </p>
                @if ($package->guest_capacity)
                    <p class="mt-1 text-xs text-brown-light">Kapasitas hingga {{ $package->guest_capacity }} tamu</p>
                @endif
            </div>

            @if ($package->activeServices->isNotEmpty())
                <div class="border-t border-champagne/40 pt-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-brown mb-2">Layanan Termasuk:</p>
                    <ul class="space-y-1.5 text-xs text-brown-light">
                        @foreach ($package->activeServices as $srv)
                            <li class="flex justify-between gap-2">
                                <span>{{ $srv->name }}</span>
                                <span class="font-medium text-brown">x{{ $srv->pivot->quantity }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

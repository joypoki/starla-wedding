@extends('layouts.app')

@section('title', 'Konfirmasi Pengajuan Booking')

@section('content')
<div class="mb-6">
    <nav class="text-xs text-brown-light mb-1">
        <a href="{{ route('packages.catalog') }}" class="hover:underline">Katalog Paket</a> /
        <span class="text-brown font-medium">Konfirmasi Booking</span>
    </nav>
    <h1 class="page-title">Konfirmasi Pengajuan Booking</h1>
    <p class="page-subtitle">Periksa kembali detail paket, harga resmi, dan informasi acara sebelum mengirimkan pengajuan.</p>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 card space-y-5">
        <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
            Detail Pemesanan & Acara
        </h2>

        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
            <div>
                <dt class="text-brown-light">Nama Pemesan</dt>
                <dd class="font-medium text-brown">{{ Auth::user()->name }}</dd>
            </div>
            <div>
                <dt class="text-brown-light">Email</dt>
                <dd class="font-medium text-brown">{{ Auth::user()->email }}</dd>
            </div>
            <div>
                <dt class="text-brown-light">Nomor Telepon</dt>
                <dd class="font-medium text-brown">{{ $input['phone'] }}</dd>
            </div>
            <div>
                <dt class="text-brown-light">Nama Pasangan</dt>
                <dd class="font-medium text-brown">{{ $input['partner_name'] ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-brown-light">Tanggal Acara</dt>
                <dd class="font-medium text-brown">{{ \Carbon\Carbon::parse($input['event_date'])->translatedFormat('d F Y') }}</dd>
            </div>
            <div>
                <dt class="text-brown-light">Waktu Mulai</dt>
                <dd class="font-medium text-brown">{{ $input['event_time'] ?: 'Belum ditentukan' }}</dd>
            </div>
            <div>
                <dt class="text-brown-light">Perkiraan Tamu</dt>
                <dd class="font-medium text-brown">{{ $input['guest_count'] }} orang</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-brown-light">Lokasi Acara</dt>
                <dd class="font-medium text-brown">{{ $input['event_location'] }}</dd>
            </div>
            @if (! empty($input['notes']))
                <div class="sm:col-span-2">
                    <dt class="text-brown-light">Catatan Tambahan</dt>
                    <dd class="text-brown">{{ $input['notes'] }}</dd>
                </div>
            @endif
        </dl>

        <form method="POST" action="{{ route('customer.bookings.store') }}" class="pt-4 border-t border-champagne/40 flex flex-wrap gap-3">
            @csrf
            <input type="hidden" name="package_id" value="{{ $package->id }}">
            <input type="hidden" name="phone" value="{{ $input['phone'] }}">
            <input type="hidden" name="partner_name" value="{{ $input['partner_name'] ?? '' }}">
            <input type="hidden" name="event_date" value="{{ $input['event_date'] }}">
            <input type="hidden" name="event_time" value="{{ $input['event_time'] ?? '' }}">
            <input type="hidden" name="event_location" value="{{ $input['event_location'] }}">
            <input type="hidden" name="guest_count" value="{{ $input['guest_count'] }}">
            <input type="hidden" name="notes" value="{{ $input['notes'] ?? '' }}">

            <button type="submit" class="btn-primary">Konfirmasi & Kirim Pengajuan</button>
            <a href="{{ route('customer.bookings.create', $package) }}" class="btn-secondary">Ubah Data</a>
        </form>
    </div>

    <div class="card-luxury space-y-4">
        <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
            Ringkasan Harga Resmi
        </h2>
        <div>
            <p class="font-display text-xl font-bold text-brown">{{ $package->name }}</p>
            <p class="mt-2 text-xs text-brown-light">Total Harga Paket (Snapshot)</p>
            <p class="font-display text-2xl font-bold text-gold-dark">
                Rp {{ number_format((float) $package->price, 0, ',', '.') }}
            </p>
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
@endsection

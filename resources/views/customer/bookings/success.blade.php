@extends('layouts.app')

@section('title', 'Pengajuan Booking Berhasil')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="card-luxury text-center space-y-5 py-8">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-green-100 text-green-700">
            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </div>

        <div>
            <span class="badge badge-warning mb-2">{{ $booking->statusLabel() }}</span>
            <h1 class="page-title">Pengajuan Booking Berhasil Dikirim</h1>
            <p class="page-subtitle">Simpan kode booking berikut untuk memantau proses verifikasi oleh tim STARLA.</p>
        </div>

        <div class="mx-auto max-w-sm rounded-xl border border-champagne bg-ivory px-6 py-4">
            <p class="text-xs uppercase tracking-widest text-brown-light">Kode Booking Anda</p>
            <p class="mt-1 font-display text-2xl font-bold tracking-wider text-brown">{{ $booking->booking_code }}</p>
        </div>

        <div class="mx-auto max-w-lg text-left rounded-xl border border-champagne/50 bg-white/80 p-5 text-sm space-y-2">
            <div class="flex justify-between gap-2">
                <span class="text-brown-light">Paket:</span>
                <span class="font-semibold text-brown">{{ $booking->package_name_snapshot }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-brown-light">Total Harga Paket:</span>
                <span class="font-semibold text-gold-dark">Rp {{ number_format((float) $booking->package_price_snapshot, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-brown-light">Tanggal Acara:</span>
                <span class="font-medium text-brown">{{ $booking->event_date->translatedFormat('d F Y') }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-brown-light">Lokasi:</span>
                <span class="font-medium text-brown text-right">{{ $booking->event_location }}</span>
            </div>
        </div>

        <div class="flex flex-wrap justify-center gap-3 pt-2">
            <a href="{{ route('customer.bookings.show', $booking) }}" class="btn-primary">Lihat Detail Booking</a>
            <a href="{{ route('customer.bookings.index') }}" class="btn-secondary">Riwayat Booking Saya</a>
        </div>
    </div>
</div>
@endsection

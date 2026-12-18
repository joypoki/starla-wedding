@extends('layouts.app')

@section('title', $package->name . ' — Katalog Paket')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('packages.catalog') }}" class="hover:underline">Katalog Paket</a> /
            <span class="text-brown font-medium">{{ $package->name }}</span>
        </nav>
        <h1 class="page-title">{{ $package->name }}</h1>
    </div>
    <a href="{{ route('packages.catalog') }}" class="btn-secondary shrink-0">Kembali ke Katalog</a>
</div>

<div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        <div class="card-luxury overflow-hidden p-0">
            @if ($package->image_url)
                <img src="{{ $package->image_url }}" alt="{{ $package->name }}" class="h-72 w-full object-cover sm:h-96">
            @else
                <div class="flex h-64 w-full flex-col items-center justify-center bg-ivory border-b border-champagne/40">
                    <span class="font-display text-3xl font-bold tracking-wider text-gold-dark">STARLA</span>
                    <span class="mt-1 text-xs uppercase tracking-widest text-brown-light">Wedding Organizer</span>
                </div>
            @endif

            <div class="p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-champagne/40 pb-4">
                    <div>
                        <p class="text-xs uppercase tracking-wider text-brown-light">Investasi Paket</p>
                        <p class="font-display text-3xl font-bold text-gold-dark">
                            Rp {{ number_format((float) $package->price, 0, ',', '.') }}
                        </p>
                    </div>
                    @if ($package->guest_capacity)
                        <div class="rounded-xl border border-champagne bg-ivory px-4 py-2 text-center">
                            <p class="text-xs text-brown-light">Kapasitas Tamu</p>
                            <p class="font-semibold text-brown">{{ $package->guest_capacity }} Orang</p>
                        </div>
                    @endif
                </div>

                <div>
                    <h2 class="font-display text-lg font-semibold text-brown mb-2">Deskripsi Paket</h2>
                    <p class="text-sm leading-relaxed text-brown-light whitespace-pre-line">
                        {{ $package->description ?: 'Paket pernikahan eksklusif dengan standar layanan terbaik dari STARLA Wedding Organizer.' }}
                    </p>
                </div>

                @can('create', \App\Models\Booking::class)
                    <div class="pt-4 border-t border-champagne/40 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-brown-light">Siap merencanakan hari spesial Anda dengan paket ini?</p>
                        <a href="{{ route('customer.bookings.create', $package) }}" class="btn-primary">
                            Pesan Sekarang
                        </a>
                    </div>
                @endcan
            </div>
        </div>
    </div>

    <div>
        <div class="card-luxury space-y-4">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                Layanan yang Termasuk
            </h2>

            @if ($package->activeServices->isEmpty())
                <p class="text-sm text-brown-light">Informasi rincian layanan sedang disiapkan.</p>
            @else
                <ul class="space-y-3">
                    @foreach ($package->activeServices as $srv)
                        <li class="rounded-lg border border-champagne/50 bg-white/80 p-3">
                            <div class="flex items-start justify-between gap-2">
                                <span class="font-medium text-sm text-brown">{{ $srv->name }}</span>
                                <span class="badge badge-gold shrink-0">x{{ $srv->pivot->quantity }}</span>
                            </div>
                            @if ($srv->description)
                                <p class="mt-1 text-xs text-brown-light">{{ $srv->description }}</p>
                            @endif
                            @if ($srv->pivot->notes)
                                <p class="mt-1 text-xs italic text-gold-dark">Catatan: {{ $srv->pivot->notes }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
@endsection

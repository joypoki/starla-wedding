@extends('layouts.app')

@section('title', 'Katalog Paket Wedding')

@section('content')
<div class="mb-6">
    <h1 class="page-title">Katalog Paket Wedding</h1>
    <p class="page-subtitle">Temukan pilihan paket pernikahan terbaik STARLA Wedding Organizer sesuai kebutuhan Anda.</p>
</div>

{{-- Search & Price Filter with Loading State --}}
<div class="card-luxury mb-8" x-data="{ loading: false }">
    <form method="GET"
          action="{{ route('packages.catalog') }}"
          @submit="loading = true"
          class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="lg:col-span-2">
            <label for="search" class="form-label">Cari Paket</label>
            <input id="search"
                   type="text"
                   name="search"
                   value="{{ $search }}"
                   placeholder="Cari nama atau konsep paket..."
                   class="form-input">
        </div>

        <div>
            <label for="min_price" class="form-label">Harga Minimal (Rp)</label>
            <input id="min_price"
                   type="number"
                   name="min_price"
                   min="0"
                   value="{{ $minPrice }}"
                   placeholder="0"
                   class="form-input">
        </div>

        <div>
            <label for="max_price" class="form-label">Harga Maksimal (Rp)</label>
            <input id="max_price"
                   type="number"
                   name="max_price"
                   min="0"
                   value="{{ $maxPrice }}"
                   placeholder="200000000"
                   class="form-input">
        </div>

        <div>
            <label for="sort" class="form-label">Urutkan</label>
            <select id="sort" name="sort" class="form-input">
                <option value="latest" @selected($sort === 'latest')>Terbaru</option>
                <option value="price_asc" @selected($sort === 'price_asc')>Harga Terendah</option>
                <option value="price_desc" @selected($sort === 'price_desc')>Harga Tertinggi</option>
            </select>
        </div>

        <div class="flex flex-wrap items-center gap-3 sm:col-span-2 lg:col-span-5">
            <button type="submit" class="btn-primary" :disabled="loading">
                <span x-show="!loading">Terapkan Filter</span>
                <span x-show="loading" style="display: none;">Memuat paket...</span>
            </button>
            <a href="{{ route('packages.catalog') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</div>

{{-- Catalog Grid --}}
@if ($packages->isEmpty())
    <div class="card-luxury py-12 text-center">
        <p class="font-display text-xl font-semibold text-brown">Belum Ada Paket yang Tersedia</p>
        <p class="mt-2 text-sm text-brown-light">Coba ubah kata kunci pencarian atau rentang harga Anda.</p>
    </div>
@else
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($packages as $package)
            <article class="card-luxury flex flex-col justify-between overflow-hidden p-0">
                <div>
                    @if ($package->image_url)
                        <img src="{{ $package->image_url }}"
                             alt="{{ $package->name }}"
                             class="h-52 w-full object-cover">
                    @else
                        <div class="flex h-52 w-full flex-col items-center justify-center bg-ivory border-b border-champagne/40 px-4 text-center">
                            <span class="font-display text-2xl font-bold tracking-wider text-gold-dark">STARLA</span>
                            <span class="mt-1 text-xs uppercase tracking-widest text-brown-light">Wedding Package</span>
                        </div>
                    @endif

                    <div class="p-6 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="font-display text-xl font-bold text-brown">{{ $package->name }}</h2>
                            @if ($package->guest_capacity)
                                <span class="badge badge-gold shrink-0">{{ $package->guest_capacity }} Tamu</span>
                            @endif
                        </div>

                        <p class="font-display text-lg font-bold text-gold-dark">
                            Rp {{ number_format((float) $package->price, 0, ',', '.') }}
                        </p>

                        <p class="text-sm text-brown-light line-clamp-3">
                            {{ \Illuminate\Support\Str::limit($package->description ?: 'Paket wedding elegan dengan pendampingan tim profesional STARLA.', 140) }}
                        </p>

                        @if ($package->activeServices->isNotEmpty())
                            <div class="pt-2">
                                <p class="text-xs font-semibold uppercase tracking-wide text-brown mb-1.5">Layanan Termasuk:</p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($package->activeServices->take(4) as $srv)
                                        <span class="rounded-full border border-champagne bg-ivory px-2.5 py-0.5 text-xs text-brown">
                                            {{ $srv->name }}
                                        </span>
                                    @endforeach
                                    @if ($package->activeServices->count() > 4)
                                        <span class="text-xs text-brown-light self-center">
                                            +{{ $package->activeServices->count() - 4 }} lainnya
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="border-t border-champagne/40 bg-white/60 px-6 py-4">
                    <a href="{{ route('packages.catalog.show', $package) }}" class="btn-primary w-full">
                        Lihat Detail Paket
                    </a>
                </div>
            </article>
        @endforeach
    </div>

    <div class="mt-8">
        {{ $packages->links() }}
    </div>
@endif
@endsection

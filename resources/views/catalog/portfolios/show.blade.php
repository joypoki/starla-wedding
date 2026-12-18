@extends(auth()->check() ? 'layouts.app' : 'layouts.public')

@section('title', $portfolio->title . ' — Portofolio STARLA')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('portfolios.gallery') }}" class="hover:underline">Galeri Portofolio</a> /
            <span class="text-brown font-medium">{{ $portfolio->title }}</span>
        </nav>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="page-title">{{ $portfolio->title }}</h1>
            @if ($portfolio->effectiveCategory())
                <span class="badge badge-gold">{{ $portfolio->effectiveCategory() }}</span>
            @endif
        </div>
    </div>

    <a href="{{ route('portfolios.gallery') }}" class="btn-secondary shrink-0">Kembali ke Galeri</a>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 card overflow-hidden p-0">
        @if ($portfolio->image_url)
            <img src="{{ $portfolio->image_url }}" alt="{{ $portfolio->title }}" class="max-h-[520px] w-full object-cover">
        @else
            <div class="flex h-72 w-full flex-col items-center justify-center bg-ivory border-b border-champagne/40">
                <span class="font-display text-3xl font-bold text-gold-dark">STARLA</span>
                <span class="text-xs uppercase tracking-widest text-brown-light mt-1">Wedding Portfolio</span>
            </div>
        @endif

        <div class="p-6 space-y-4">
            <h2 class="font-display text-xl font-semibold text-brown">Konsep & Cerita Pernikahan</h2>
            <p class="text-sm text-brown-light leading-relaxed whitespace-pre-line">
                {{ $portfolio->description ?: 'Dokumentasi perayaan pernikahan eksklusif yang dirangkai secara menyeluruh oleh tim STARLA Wedding Organizer.' }}
            </p>
        </div>
    </div>

    <div class="space-y-6">
        <div class="card space-y-4 text-sm">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">Detail Acara</h2>

            @if ($portfolio->location)
                <div>
                    <p class="text-xs text-brown-light">Lokasi / Venue</p>
                    <p class="font-medium text-brown">{{ $portfolio->location }}</p>
                </div>
            @endif

            @if ($portfolio->event_date)
                <div>
                    <p class="text-xs text-brown-light">Waktu Pelaksanaan</p>
                    <p class="font-medium text-brown">{{ $portfolio->event_date->translatedFormat('F Y') }}</p>
                </div>
            @endif

            @if ($portfolio->vendor && $portfolio->vendor->isActive())
                <div>
                    <p class="text-xs text-brown-light">Partner Vendor Terkait</p>
                    <a href="{{ route('vendors.catalog.show', $portfolio->vendor) }}" class="font-semibold text-gold-dark hover:underline">
                        {{ $portfolio->vendor->name }}
                    </a>
                    @if ($portfolio->vendor->category)
                        <p class="text-xs text-brown-light">{{ $portfolio->vendor->category }}</p>
                    @endif
                </div>
            @endif

            <div class="pt-3 border-t border-champagne/40">
                @auth
                    <a href="{{ route('packages.catalog') }}" class="btn-primary w-full text-center">Jelajahi Paket Wedding</a>
                @else
                    <a href="{{ route('login') }}" class="btn-primary w-full text-center">Masuk untuk Konsultasi & Booking</a>
                @endauth
            </div>
        </div>
    </div>
</div>

@if ($relatedPortfolios->isNotEmpty())
    <div class="mt-10">
        <h2 class="font-display text-xl font-bold text-brown mb-4">Portofolio Serupa Lainnya</h2>
        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
            @foreach ($relatedPortfolios as $item)
                <a href="{{ route('portfolios.gallery.show', $item) }}" class="card-luxury overflow-hidden p-0 group">
                    @if ($item->image_url)
                        <img src="{{ $item->image_url }}" alt="{{ $item->title }}" class="h-44 w-full object-cover transition duration-300 group-hover:scale-105">
                    @endif
                    <div class="p-4">
                        <p class="font-display font-semibold text-brown group-hover:text-gold-dark">{{ $item->title }}</p>
                        <p class="text-xs text-brown-light mt-1">{{ $item->effectiveCategory() ?? 'STARLA Wedding' }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
@endif
@endsection

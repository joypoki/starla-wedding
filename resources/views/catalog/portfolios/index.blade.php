@extends(auth()->check() ? 'layouts.app' : 'layouts.public')

@section('title', 'Galeri Portofolio STARLA')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="page-title">Galeri Portofolio STARLA</h1>
        <p class="page-subtitle">Inspirasi nyata perayaan pernikahan elegan yang telah dirangkai bersama tim profesional dan partner vendor kami.</p>
    </div>
    <a href="{{ route('vendors.catalog') }}" class="btn-secondary shrink-0">Jelajahi Partner Vendor</a>
</div>

{{-- Filter Bar --}}
<div class="card-luxury mb-8">
    <form method="GET" action="{{ route('portfolios.gallery') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="lg:col-span-2">
            <label for="search" class="form-label">Cari Konsep, Venue, atau Vendor</label>
            <input id="search" type="text" name="search" value="{{ $search }}" placeholder="Contoh: ballroom, garden, dekorasi..." class="form-input">
        </div>

        <div>
            <label for="category" class="form-label">Kategori</label>
            <select id="category" name="category" class="form-input">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary flex-1">Filter Galeri</button>
            <a href="{{ route('portfolios.gallery') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</div>

@if ($portfolios->isEmpty())
    <div class="card-luxury py-12 text-center">
        <p class="font-display text-xl font-semibold text-brown">Belum Ada Portofolio yang Ditampilkan</p>
        <p class="mt-2 text-sm text-brown-light">Coba ubah filter kategori atau kata kunci pencarian Anda.</p>
    </div>
@else
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($portfolios as $portfolio)
            <article class="card-luxury flex flex-col justify-between overflow-hidden p-0">
                <div>
                    <a href="{{ route('portfolios.gallery.show', $portfolio) }}" class="block overflow-hidden relative">
                        @if ($portfolio->image_url)
                            <img src="{{ $portfolio->image_url }}" alt="{{ $portfolio->title }}" class="h-60 w-full object-cover transition duration-300 hover:scale-105">
                        @else
                            <div class="flex h-60 w-full flex-col items-center justify-center bg-ivory border-b border-champagne/40 px-4 text-center">
                                <span class="font-display text-2xl font-bold tracking-wider text-gold-dark">STARLA</span>
                                <span class="mt-1 text-xs uppercase tracking-widest text-brown-light">Wedding Portfolio</span>
                            </div>
                        @endif

                        @if ($portfolio->is_featured)
                            <span class="absolute top-3 left-3 rounded-full bg-brown/90 px-3 py-1 text-[11px] font-medium text-champagne">
                                Pilihan Unggulan
                            </span>
                        @endif
                    </a>

                    <div class="p-6 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            @if ($portfolio->effectiveCategory())
                                <span class="badge badge-gold">{{ $portfolio->effectiveCategory() }}</span>
                            @endif
                            @if ($portfolio->event_date)
                                <span class="text-xs text-brown-light">{{ $portfolio->event_date->translatedFormat('M Y') }}</span>
                            @endif
                        </div>

                        <h2 class="font-display text-xl font-bold text-brown">
                            <a href="{{ route('portfolios.gallery.show', $portfolio) }}" class="hover:text-gold-dark transition-colors">
                                {{ $portfolio->title }}
                            </a>
                        </h2>

                        @if ($portfolio->location)
                            <p class="text-xs font-medium text-gold-dark">{{ $portfolio->location }}</p>
                        @endif

                        <p class="text-sm text-brown-light line-clamp-3">
                            {{ \Illuminate\Support\Str::limit($portfolio->description ?: 'Dokumentasi konsep pernikahan eksklusif oleh STARLA Wedding Organizer.', 130) }}
                        </p>
                    </div>
                </div>

                <div class="border-t border-champagne/40 bg-ivory/60 px-6 py-4 flex items-center justify-between gap-3">
                    <div class="min-w-0 text-xs text-brown-light truncate">
                        @if ($portfolio->vendor && $portfolio->vendor->isActive())
                            Vendor: <a href="{{ route('vendors.catalog.show', $portfolio->vendor) }}" class="font-medium text-brown hover:underline">{{ $portfolio->vendor->name }}</a>
                        @else
                            STARLA Curated
                        @endif
                    </div>

                    <a href="{{ route('portfolios.gallery.show', $portfolio) }}" class="text-xs font-semibold text-gold-dark hover:underline shrink-0">
                        Lihat Detail &rarr;
                    </a>
                </div>
            </article>
        @endforeach
    </div>

    @if ($portfolios->hasPages())
        <div class="mt-8">
            {{ $portfolios->links() }}
        </div>
    @endif
@endif
@endsection

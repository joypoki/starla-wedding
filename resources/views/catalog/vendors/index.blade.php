@extends(auth()->check() ? 'layouts.app' : 'layouts.public')

@section('title', 'Katalog Partner Vendor')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="page-title">Katalog Partner Vendor</h1>
        <p class="page-subtitle">Kenali rekanan vendor terbaik STARLA Wedding Organizer yang siap mendukung momen istimewa Anda.</p>
    </div>
    <a href="{{ route('portfolios.gallery') }}" class="btn-secondary shrink-0">Lihat Galeri Portofolio</a>
</div>

{{-- Search & Category Filter --}}
<div class="card-luxury mb-8">
    <form method="GET" action="{{ route('vendors.catalog') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="lg:col-span-2">
            <label for="search" class="form-label">Cari Vendor atau Layanan</label>
            <input id="search" type="text" name="search" value="{{ $search }}" placeholder="Cari nama vendor, layanan, atau kota..." class="form-input">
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
            <button type="submit" class="btn-primary flex-1">Cari Vendor</button>
            <a href="{{ route('vendors.catalog') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</div>

@if ($vendors->isEmpty())
    <div class="card-luxury py-12 text-center">
        <p class="font-display text-xl font-semibold text-brown">Belum Ada Vendor yang Sesuai</p>
        <p class="mt-2 text-sm text-brown-light">Silakan ubah kata kunci atau pilih kategori vendor lain.</p>
    </div>
@else
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($vendors as $vendor)
            <article class="card-luxury flex flex-col justify-between overflow-hidden p-0">
                <div>
                    @if ($vendor->image_url)
                        <img src="{{ $vendor->image_url }}" alt="{{ $vendor->name }}" class="h-52 w-full object-cover">
                    @else
                        <div class="flex h-52 w-full flex-col items-center justify-center bg-ivory border-b border-champagne/40 px-4 text-center">
                            <span class="font-display text-2xl font-bold tracking-wider text-gold-dark">STARLA</span>
                            <span class="mt-1 text-xs uppercase tracking-widest text-brown-light">{{ $vendor->category ?: 'Wedding Vendor' }}</span>
                        </div>
                    @endif

                    <div class="p-6 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="font-display text-xl font-bold text-brown">{{ $vendor->name }}</h2>
                            @if ($vendor->category)
                                <span class="badge badge-gold shrink-0">{{ $vendor->category }}</span>
                            @endif
                        </div>

                        @if ($vendor->city)
                            <p class="text-xs font-medium text-gold-dark">{{ $vendor->city }}</p>
                        @endif

                        <p class="text-sm text-brown-light line-clamp-3">
                            {{ \Illuminate\Support\Str::limit($vendor->description ?: ($vendor->services_offered ?: 'Partner vendor terkurasi STARLA Wedding Organizer.'), 140) }}
                        </p>

                        <p class="text-xs text-brown-light">
                            {{ $vendor->published_portfolios_count }} karya portofolio terpublikasi
                        </p>
                    </div>
                </div>

                <div class="border-t border-champagne/40 bg-ivory/60 px-6 py-4 flex items-center justify-between gap-3">
                    <a href="{{ route('vendors.catalog.show', $vendor) }}" class="btn-primary w-full text-center text-xs">
                        Lihat Profil Vendor
                    </a>
                </div>
            </article>
        @endforeach
    </div>

    @if ($vendors->hasPages())
        <div class="mt-8">
            {{ $vendors->links() }}
        </div>
    @endif
@endif
@endsection

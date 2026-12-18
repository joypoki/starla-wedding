@extends(auth()->check() ? 'layouts.app' : 'layouts.public')

@section('title', $vendor->name . ' — Katalog Vendor')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('vendors.catalog') }}" class="hover:underline">Katalog Vendor</a> /
            <span class="text-brown font-medium">{{ $vendor->name }}</span>
        </nav>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="page-title">{{ $vendor->name }}</h1>
            @if ($vendor->category)
                <span class="badge badge-gold">{{ $vendor->category }}</span>
            @endif
        </div>
    </div>

    <a href="{{ route('vendors.catalog') }}" class="btn-secondary shrink-0">Kembali ke Katalog</a>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="card overflow-hidden p-0 h-fit">
        @if ($vendor->image_url)
            <img src="{{ $vendor->image_url }}" alt="{{ $vendor->name }}" class="h-60 w-full object-cover">
        @else
            <div class="flex h-52 w-full flex-col items-center justify-center bg-ivory border-b border-champagne/40">
                <span class="font-display text-3xl font-bold text-gold-dark">STARLA</span>
                <span class="text-xs uppercase tracking-widest text-brown-light mt-1">{{ $vendor->category ?: 'Partner Vendor' }}</span>
            </div>
        @endif

        <div class="p-5 space-y-3 text-sm">
            @if ($vendor->city)
                <div>
                    <p class="text-xs text-brown-light">Wilayah Layanan</p>
                    <p class="font-medium text-brown">{{ $vendor->city }}</p>
                </div>
            @endif

            @if ($vendor->website)
                <div>
                    <p class="text-xs text-brown-light">Website Resmi</p>
                    <a href="{{ $vendor->website }}" target="_blank" rel="noopener noreferrer" class="font-medium text-gold-dark hover:underline break-all">{{ $vendor->website }}</a>
                </div>
            @endif

            @if ($vendor->is_contact_public)
                @if ($vendor->phone)
                    <div>
                        <p class="text-xs text-brown-light">Telepon Bisnis</p>
                        <p class="font-medium text-brown">{{ $vendor->phone }}</p>
                    </div>
                @endif
                @if ($vendor->email)
                    <div>
                        <p class="text-xs text-brown-light">Email Bisnis</p>
                        <p class="font-medium text-brown break-all">{{ $vendor->email }}</p>
                    </div>
                @endif
            @else
                <div class="rounded-lg border border-champagne/50 bg-ivory/70 p-3 text-xs text-brown-light">
                    Koordinasi dan pemesanan bersama vendor ini difasilitasi resmi melalui tim konsultan STARLA Wedding Organizer.
                </div>
            @endif
        </div>
    </div>

    <div class="lg:col-span-2 space-y-6">
        <div class="card space-y-4">
            <div>
                <h2 class="font-display text-lg font-semibold text-brown mb-1">Tentang Vendor</h2>
                <p class="text-sm text-brown-light leading-relaxed whitespace-pre-line">
                    {{ $vendor->description ?: 'Partner terpercaya STARLA Wedding Organizer.' }}
                </p>
            </div>

            @if ($vendor->services_offered)
                <div class="pt-3 border-t border-champagne/40">
                    <h2 class="font-display text-lg font-semibold text-brown mb-1">Layanan yang Tersedia</h2>
                    <p class="text-sm text-brown-light leading-relaxed whitespace-pre-line">{{ $vendor->services_offered }}</p>
                </div>
            @endif
        </div>

        <div class="card">
            <h2 class="font-display text-lg font-semibold text-brown mb-4">Galeri Portofolio Terkait</h2>

            @if ($vendor->publishedPortfolios->isEmpty())
                <p class="text-sm text-brown-light">Belum ada portofolio publik yang ditampilkan untuk vendor ini.</p>
            @else
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($vendor->publishedPortfolios as $item)
                        <a href="{{ route('portfolios.gallery.show', $item) }}" class="group rounded-xl border border-champagne/50 bg-ivory/50 overflow-hidden transition hover:shadow-card">
                            @if ($item->image_url)
                                <img src="{{ $item->image_url }}" alt="{{ $item->title }}" class="h-44 w-full object-cover transition duration-300 group-hover:scale-105">
                            @else
                                <div class="flex h-44 w-full items-center justify-center bg-ivory text-xs text-brown-light">STARLA Portfolio</div>
                            @endif
                            <div class="p-4">
                                <p class="font-display font-semibold text-brown group-hover:text-gold-dark">{{ $item->title }}</p>
                                <p class="text-xs text-brown-light mt-1">
                                    {{ $item->location ?: 'STARLA Wedding' }}
                                    @if ($item->event_date) • {{ $item->event_date->translatedFormat('M Y') }} @endif
                                </p>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

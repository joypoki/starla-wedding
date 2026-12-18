@extends('layouts.public')

@section('full_bleed', true)
@section('title', 'STARLA Wedding Organizer — Wujudkan Pernikahan Impian Anda')
@section('meta_description', $heroPortfolio?->description ? \Illuminate\Support\Str::limit($heroPortfolio->description, 155) : 'STARLA Wedding Organizer menghadirkan layanan perencanaan pernikahan mewah, paket lengkap, galeri portofolio nyata, dan partner vendor profesional.')
@if ($heroPortfolio?->image_url)
    @section('og_image', $heroPortfolio->image_url)
@endif

@section('content')
{{-- A. HERO SECTION --}}
<section class="relative overflow-hidden border-b border-champagne/50 bg-gradient-to-br from-ivory via-warm-white to-champagne-50">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12">
            <div class="lg:col-span-6 space-y-6">
                <div class="inline-flex items-center gap-2 rounded-full border border-champagne bg-white/80 px-4 py-1.5 text-xs font-medium uppercase tracking-widest text-gold-dark">
                    STARLA Wedding Organizer
                </div>

                <h1 class="font-display text-4xl font-bold leading-tight text-brown sm:text-5xl">
                    {{ $heroPortfolio?->title ?: 'Merangkai Setiap Momen Pernikahan Menjadi Kenangan Abadi' }}
                </h1>

                <p class="text-base leading-relaxed text-brown-light max-w-xl">
                    {{ $heroPortfolio?->description
                        ? \Illuminate\Support\Str::limit($heroPortfolio->description, 220)
                        : 'Kami mendampingi setiap tahap persiapan pernikahan Anda dengan sentuhan keanggunan, koordinasi vendor profesional, dan perencanaan yang tertata rapi.' }}
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <a href="{{ route('register') }}" class="btn-primary">
                        Daftar untuk Booking
                    </a>
                    <a href="{{ route('login') }}" class="btn-secondary">
                        Masuk
                    </a>
                    <a href="{{ route('portfolios.gallery') }}" class="text-sm font-medium text-gold-dark hover:underline px-2 py-2">
                        Jelajahi Portofolio &rarr;
                    </a>
                </div>
            </div>

            <div class="lg:col-span-6">
                @if ($heroPortfolio && $heroPortfolio->image_url)
                    <div class="relative overflow-hidden rounded-2xl border border-champagne shadow-luxury bg-white p-2">
                        <img src="{{ $heroPortfolio->image_url }}"
                             alt="{{ $heroPortfolio->title }}"
                             class="aspect-[4/3] w-full rounded-xl object-cover">
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 px-2 pb-1">
                            <div>
                                <p class="font-display text-base font-semibold text-brown">{{ $heroPortfolio->title }}</p>
                                <p class="text-xs text-brown-light">
                                    {{ $heroPortfolio->effectiveCategory() ?? 'Portofolio Unggulan' }}
                                    @if ($heroPortfolio->location) &bull; {{ $heroPortfolio->location }} @endif
                                </p>
                            </div>
                            <a href="{{ route('portfolios.gallery.show', $heroPortfolio) }}" class="text-xs font-semibold text-gold-dark hover:underline">
                                Detail Karya &rarr;
                            </a>
                        </div>
                    </div>
                @else
                    <div class="flex aspect-[4/3] w-full flex-col items-center justify-center rounded-2xl border border-champagne bg-gradient-to-br from-brown-dark via-brown to-brown-light p-8 text-center shadow-luxury">
                        <div class="mb-4 flex items-center gap-3">
                            <span class="h-px w-10 bg-gold-light"></span>
                            <span class="text-xs uppercase tracking-[0.25em] text-gold-light">Luxury Wedding</span>
                            <span class="h-px w-10 bg-gold-light"></span>
                        </div>
                        <p class="font-display text-4xl font-bold tracking-wider text-champagne">STARLA</p>
                        <p class="mt-2 text-xs uppercase tracking-[0.3em] text-gold-light">Wedding Organizer</p>
                        <p class="mt-4 max-w-sm text-sm text-champagne-100 leading-relaxed">
                            Setiap detail dirancang dengan ketelitian dan dedikasi penuh untuk hari paling bermakna dalam hidup Anda.
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- B. SECTION LAYANAN --}}
<section id="layanan" class="py-16 bg-warm-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-10 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-gold-dark">Layanan Terkurasi</p>
                <h2 class="mt-1 font-display text-3xl font-bold text-brown">Layanan Pernikahan Kami</h2>
                <p class="mt-2 text-sm text-brown-light max-w-2xl">
                    Pilihan layanan aktif yang siap dikombinasikan sesuai konsep dan kebutuhan perayaan Anda.
                </p>
            </div>
        </div>

        @if ($services->isEmpty())
            <div class="card-luxury py-12 text-center">
                <p class="font-display text-lg font-semibold text-brown">Daftar Layanan Sedang Disiapkan</p>
                <p class="mt-1 text-sm text-brown-light">Layanan aktif yang dipublikasikan akan tampil otomatis di bagian ini.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($services as $service)
                    <article class="card-luxury flex flex-col justify-between overflow-hidden p-0 transition duration-200 hover:-translate-y-0.5 hover:shadow-luxury">
                        <div>
                            @if ($service->image_url)
                                <img src="{{ $service->image_url }}"
                                     alt="{{ $service->name }}"
                                     loading="lazy"
                                     class="aspect-[16/10] w-full object-cover">
                            @else
                                <div class="flex aspect-[16/10] w-full flex-col items-center justify-center border-b border-champagne/40 bg-ivory px-4 text-center">
                                    <span class="font-display text-xl font-bold tracking-wider text-gold-dark">STARLA</span>
                                    <span class="mt-1 text-[11px] uppercase tracking-widest text-brown-light">Layanan Wedding</span>
                                </div>
                            @endif

                            <div class="p-6 space-y-2.5">
                                <h3 class="font-display text-xl font-bold text-brown">{{ $service->name }}</h3>

                                @if ((float) $service->price > 0)
                                    <p class="text-sm font-semibold text-gold-dark">
                                        Mulai Rp {{ number_format((float) $service->price, 0, ',', '.') }}
                                    </p>
                                @endif

                                <p class="text-sm text-brown-light line-clamp-3">
                                    {{ \Illuminate\Support\Str::limit($service->description ?: 'Layanan pernikahan profesional oleh tim STARLA Wedding Organizer.', 135) }}
                                </p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- C. SECTION PAKET WEDDING --}}
<section id="paket" class="border-y border-champagne/40 bg-ivory/70 py-16">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-10 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-gold-dark">Paket Eksklusif</p>
                <h2 class="mt-1 font-display text-3xl font-bold text-brown">Pilihan Paket Wedding</h2>
                <p class="mt-2 text-sm text-brown-light max-w-2xl">
                    Paket lengkap beserta rincian layanan aktif yang telah dirancang untuk memudahkan perencanaan pernikahan Anda.
                </p>
            </div>
            <a href="{{ route('login') }}" class="btn-secondary shrink-0 text-xs sm:text-sm">Masuk ke Portal Customer</a>
        </div>

        @if ($packages->isEmpty())
            <div class="card-luxury py-12 text-center">
                <p class="font-display text-lg font-semibold text-brown">Belum Ada Paket Aktif yang Ditampilkan</p>
                <p class="mt-1 text-sm text-brown-light">Paket berstatus aktif dari Admin akan otomatis muncul di sini.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($packages as $package)
                    <article class="card-luxury flex flex-col justify-between overflow-hidden p-0 transition duration-200 hover:-translate-y-0.5 hover:shadow-luxury">
                        <div>
                            @if ($package->image_url)
                                <img src="{{ $package->image_url }}"
                                     alt="{{ $package->name }}"
                                     loading="lazy"
                                     class="aspect-[16/10] w-full object-cover">
                            @else
                                <div class="flex aspect-[16/10] w-full flex-col items-center justify-center border-b border-champagne/40 bg-ivory px-4 text-center">
                                    <span class="font-display text-2xl font-bold tracking-wider text-gold-dark">STARLA</span>
                                    <span class="mt-1 text-xs uppercase tracking-widest text-brown-light">Wedding Package</span>
                                </div>
                            @endif

                            <div class="p-6 space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="font-display text-xl font-bold text-brown">{{ $package->name }}</h3>
                                    @if ($package->guest_capacity)
                                        <span class="badge badge-gold shrink-0">{{ $package->guest_capacity }} Tamu</span>
                                    @endif
                                </div>

                                <p class="font-display text-lg font-bold text-gold-dark">
                                    Rp {{ number_format((float) $package->price, 0, ',', '.') }}
                                </p>

                                <p class="text-sm text-brown-light line-clamp-3">
                                    {{ \Illuminate\Support\Str::limit($package->description ?: 'Paket wedding elegan dengan pendampingan tim profesional STARLA.', 135) }}
                                </p>

                                @if ($package->activeServices->isNotEmpty())
                                    <div class="pt-2">
                                        <p class="text-[11px] font-semibold uppercase tracking-wide text-brown mb-1.5">Fasilitas Layanan:</p>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($package->activeServices->take(4) as $srv)
                                                <span class="rounded-full border border-champagne bg-white px-2.5 py-0.5 text-xs text-brown">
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

                        <div class="border-t border-champagne/40 bg-ivory/60 px-6 py-4">
                            <a href="{{ route('login') }}" class="btn-primary w-full text-center text-xs">
                                Masuk untuk Detail &amp; Booking
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- D. SECTION PORTOFOLIO --}}
<section id="portofolio" class="py-16 bg-warm-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-10 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-gold-dark">Dokumentasi Nyata</p>
                <h2 class="mt-1 font-display text-3xl font-bold text-brown">Galeri Portofolio STARLA</h2>
                <p class="mt-2 text-sm text-brown-light max-w-2xl">
                    Inspirasi karya pernikahan yang telah dikurasi dan dipublikasikan oleh tim kami.
                </p>
            </div>
            <a href="{{ route('portfolios.gallery') }}" class="btn-secondary shrink-0 text-xs sm:text-sm">Lihat Semua Portofolio</a>
        </div>

        @if ($portfolios->isEmpty())
            <div class="card-luxury py-12 text-center">
                <p class="font-display text-lg font-semibold text-brown">Galeri Portofolio Segera Hadir</p>
                <p class="mt-1 text-sm text-brown-light">Portofolio berstatus published dan aktif akan tampil di galeri ini.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($portfolios as $portfolio)
                    <article class="card-luxury flex flex-col justify-between overflow-hidden p-0 transition duration-200 hover:-translate-y-0.5 hover:shadow-luxury">
                        <div>
                            <a href="{{ route('portfolios.gallery.show', $portfolio) }}" class="relative block overflow-hidden">
                                @if ($portfolio->image_url)
                                    <img src="{{ $portfolio->image_url }}"
                                         alt="{{ $portfolio->title }}"
                                         loading="lazy"
                                         class="aspect-[4/3] w-full object-cover transition duration-300 hover:scale-105">
                                @else
                                    <div class="flex aspect-[4/3] w-full flex-col items-center justify-center border-b border-champagne/40 bg-ivory px-4 text-center">
                                        <span class="font-display text-2xl font-bold tracking-wider text-gold-dark">STARLA</span>
                                        <span class="mt-1 text-xs uppercase tracking-widest text-brown-light">Wedding Portfolio</span>
                                    </div>
                                @endif

                                @if ($portfolio->is_featured)
                                    <span class="absolute top-3 left-3 rounded-full bg-brown/90 px-3 py-1 text-[11px] font-medium text-champagne">
                                        Unggulan
                                    </span>
                                @endif
                            </a>

                            <div class="p-6 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    @if ($portfolio->effectiveCategory())
                                        <span class="badge badge-gold">{{ $portfolio->effectiveCategory() }}</span>
                                    @endif
                                    @if ($portfolio->location)
                                        <span class="text-xs font-medium text-gold-dark">{{ $portfolio->location }}</span>
                                    @endif
                                </div>

                                <h3 class="font-display text-xl font-bold text-brown">
                                    <a href="{{ route('portfolios.gallery.show', $portfolio) }}" class="hover:text-gold-dark transition-colors">
                                        {{ $portfolio->title }}
                                    </a>
                                </h3>

                                @if ($portfolio->description)
                                    <p class="text-sm text-brown-light line-clamp-3">
                                        {{ \Illuminate\Support\Str::limit($portfolio->description, 130) }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="border-t border-champagne/40 bg-ivory/60 px-6 py-4 flex items-center justify-between gap-2">
                            <span class="text-xs text-brown-light truncate">
                                @if ($portfolio->vendor && $portfolio->vendor->isActive())
                                    Vendor: {{ $portfolio->vendor->name }}
                                @else
                                    STARLA Curated
                                @endif
                            </span>
                            <a href="{{ route('portfolios.gallery.show', $portfolio) }}" class="text-xs font-semibold text-gold-dark hover:underline shrink-0">
                                Lihat Detail &rarr;
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- E. SECTION VENDOR PARTNER --}}
<section id="vendor" class="border-t border-champagne/40 bg-ivory/70 py-16">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-10 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-gold-dark">Partner Terkurasi</p>
                <h2 class="mt-1 font-display text-3xl font-bold text-brown">Vendor Partner Kami</h2>
                <p class="mt-2 text-sm text-brown-light max-w-2xl">
                    Rekanan vendor aktif yang bekerja bersama STARLA Wedding Organizer dalam menghadirkan kualitas acara terbaik.
                </p>
            </div>
            <a href="{{ route('vendors.catalog') }}" class="btn-secondary shrink-0 text-xs sm:text-sm">Lihat Semua Vendor</a>
        </div>

        @if ($vendors->isEmpty())
            <div class="card-luxury py-12 text-center">
                <p class="font-display text-lg font-semibold text-brown">Daftar Partner Vendor Segera Tersedia</p>
                <p class="mt-1 text-sm text-brown-light">Vendor berstatus aktif akan tampil otomatis pada halaman ini.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($vendors as $vendor)
                    <article class="card-luxury flex flex-col justify-between overflow-hidden p-0 transition duration-200 hover:-translate-y-0.5 hover:shadow-luxury">
                        <div>
                            @if ($vendor->image_url)
                                <img src="{{ $vendor->image_url }}"
                                     alt="{{ $vendor->name }}"
                                     loading="lazy"
                                     class="aspect-[16/10] w-full object-cover">
                            @else
                                <div class="flex aspect-[16/10] w-full flex-col items-center justify-center border-b border-champagne/40 bg-ivory px-4 text-center">
                                    <span class="font-display text-xl font-bold tracking-wider text-gold-dark">STARLA</span>
                                    <span class="mt-1 text-xs uppercase tracking-widest text-brown-light">{{ $vendor->category ?: 'Partner Vendor' }}</span>
                                </div>
                            @endif

                            <div class="p-6 space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="font-display text-xl font-bold text-brown">{{ $vendor->name }}</h3>
                                    @if ($vendor->category)
                                        <span class="badge badge-gold shrink-0">{{ $vendor->category }}</span>
                                    @endif
                                </div>

                                @if ($vendor->city)
                                    <p class="text-xs font-medium text-gold-dark">{{ $vendor->city }}</p>
                                @endif

                                <p class="text-sm text-brown-light line-clamp-3">
                                    {{ \Illuminate\Support\Str::limit($vendor->description ?: ($vendor->services_offered ?: 'Partner vendor terpercaya STARLA Wedding Organizer.'), 130) }}
                                </p>

                                @if ($vendor->is_contact_public)
                                    <div class="pt-1 text-xs text-brown space-y-0.5">
                                        @if ($vendor->phone)
                                            <p>Telp: {{ $vendor->phone }}</p>
                                        @endif
                                        @if ($vendor->email)
                                            <p>Email: {{ $vendor->email }}</p>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="border-t border-champagne/40 bg-ivory/60 px-6 py-4">
                            <a href="{{ route('vendors.catalog.show', $vendor) }}" class="btn-secondary w-full text-center text-xs">
                                Lihat Profil Vendor
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- F. CALL TO ACTION --}}
<section class="bg-gradient-to-r from-brown-dark via-brown to-brown-light py-16 text-warm-white">
    <div class="mx-auto max-w-4xl px-4 text-center sm:px-6 lg:px-8 space-y-5">
        <p class="text-xs uppercase tracking-[0.25em] text-gold-light">Mulai Perjalanan Pernikahan Anda</p>
        <h2 class="font-display text-3xl font-bold !text-champagne sm:text-4xl">
            Siap Merencanakan Hari Istimewa Bersama STARLA?
        </h2>
        <p class="mx-auto max-w-2xl text-sm leading-relaxed text-champagne-100">
            Jelajahi dokumentasi karya kami di galeri portofolio atau masuk ke akun Anda untuk meninjau katalog paket, mengajukan pemesanan, dan memantau progres persiapan pernikahan.
        </p>
        <div class="flex flex-wrap items-center justify-center gap-4 pt-2">
            <a href="{{ route('register') }}" class="btn-primary">
                Daftar Akun Customer
            </a>
            <a href="{{ route('login') }}" class="inline-flex items-center justify-center rounded-lg border border-champagne px-6 py-2.5 text-sm font-medium text-champagne transition hover:bg-white/10">
                Masuk ke Akun
            </a>
            <a href="{{ route('portfolios.gallery') }}" class="inline-flex items-center justify-center rounded-lg border border-champagne/60 px-6 py-2.5 text-sm font-medium text-champagne transition hover:bg-white/10">
                Lihat Galeri Portofolio
            </a>
        </div>
    </div>
</section>
@endsection

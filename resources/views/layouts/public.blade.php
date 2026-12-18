<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'STARLA Wedding Organizer — Perencanaan Pernikahan Elegan')</title>
    <meta name="description" content="@yield('meta_description', 'STARLA Wedding Organizer membantu mewujudkan perayaan pernikahan impian Anda bersama tim perencana profesional, paket lengkap, dan partner vendor terkurasi.')">

    {{-- Open Graph Metadata --}}
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('og_title', 'STARLA Wedding Organizer')">
    <meta property="og:description" content="@yield('meta_description', 'STARLA Wedding Organizer — Perencanaan pernikahan elegan, transparan, dan terkurasi.')">
    <meta property="og:url" content="{{ url()->current() }}">
    @hasSection('og_image')
        <meta property="og:image" content="@yield('og_image')">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-warm-white text-brown antialiased" x-data="{ mobileNavOpen: false }">
    <header class="sticky top-0 z-30 border-b border-champagne/60 bg-ivory/95 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5 shrink-0">
                <span class="font-display text-2xl font-bold tracking-wide text-brown">STARLA</span>
                <span class="hidden sm:inline text-xs uppercase tracking-widest text-gold-dark">Wedding Organizer</span>
            </a>

            {{-- Desktop Navigation --}}
            <nav class="hidden md:flex items-center gap-2 lg:gap-4 text-sm font-medium" aria-label="Navigasi Publik">
                <a href="{{ route('landing') }}"
                   class="px-2.5 py-1.5 rounded-lg transition-colors {{ request()->routeIs('landing') ? 'bg-champagne/30 text-brown font-semibold' : 'text-brown-light hover:text-brown' }}">
                    Beranda
                </a>
                <a href="{{ route('landing') }}#layanan" class="px-2.5 py-1.5 rounded-lg text-brown-light hover:text-brown transition-colors">
                    Layanan
                </a>
                <a href="{{ route('landing') }}#paket" class="px-2.5 py-1.5 rounded-lg text-brown-light hover:text-brown transition-colors">
                    Paket
                </a>
                <a href="{{ route('portfolios.gallery') }}"
                   class="px-2.5 py-1.5 rounded-lg transition-colors {{ request()->routeIs('portfolios.gallery*') ? 'bg-champagne/30 text-brown font-semibold' : 'text-brown-light hover:text-brown' }}">
                    Portofolio
                </a>
                <a href="{{ route('vendors.catalog') }}"
                   class="px-2.5 py-1.5 rounded-lg transition-colors {{ request()->routeIs('vendors.catalog*') ? 'bg-champagne/30 text-brown font-semibold' : 'text-brown-light hover:text-brown' }}">
                    Katalog Vendor
                </a>
                <a href="{{ route('register') }}" class="btn-secondary !px-4 !py-2 text-sm ml-1">
                    Daftar
                </a>
                <a href="{{ route('login') }}" class="btn-primary !px-5 !py-2 text-sm">
                    Masuk
                </a>
            </nav>

            {{-- Mobile Menu Toggle --}}
            <div class="flex items-center gap-2 md:hidden">
                <a href="{{ route('register') }}" class="btn-secondary !px-3 !py-1.5 text-xs">Daftar</a>
                <a href="{{ route('login') }}" class="btn-primary !px-3.5 !py-1.5 text-xs">Masuk</a>
                <button type="button"
                        @click="mobileNavOpen = !mobileNavOpen"
                        aria-label="Toggle Menu"
                        class="rounded-lg border border-champagne/70 p-2 text-brown hover:bg-champagne/20">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Dropdown Navigation --}}
        <div x-show="mobileNavOpen"
             x-transition
             @click.away="mobileNavOpen = false"
             class="border-t border-champagne/50 bg-ivory px-4 py-3 md:hidden"
             style="display: none;">
            <div class="flex flex-col space-y-1.5 text-sm font-medium">
                <a href="{{ route('landing') }}" class="rounded-lg px-3 py-2 text-brown hover:bg-champagne/30">Beranda</a>
                <a href="{{ route('landing') }}#layanan" @click="mobileNavOpen = false" class="rounded-lg px-3 py-2 text-brown-light hover:bg-champagne/30">Layanan</a>
                <a href="{{ route('landing') }}#paket" @click="mobileNavOpen = false" class="rounded-lg px-3 py-2 text-brown-light hover:bg-champagne/30">Paket Wedding</a>
                <a href="{{ route('portfolios.gallery') }}" class="rounded-lg px-3 py-2 text-brown-light hover:bg-champagne/30">Galeri Portofolio</a>
                <a href="{{ route('vendors.catalog') }}" class="rounded-lg px-3 py-2 text-brown-light hover:bg-champagne/30">Katalog Vendor</a>
            </div>
        </div>
    </header>

    @hasSection('full_bleed')
        <main class="flex-1 w-full">
            @yield('content')
        </main>
    @else
        <main class="flex-1 mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            @yield('content')
        </main>
    @endif

    <footer class="border-t border-champagne/60 bg-ivory py-10 text-sm text-brown-light">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="font-display text-xl font-bold tracking-wide text-brown">STARLA</p>
                    <p class="text-xs uppercase tracking-widest text-gold-dark mt-0.5">Wedding Organizer</p>
                    <p class="mt-3 text-xs leading-relaxed text-brown-light">
                        Perencanaan pernikahan elegan dengan layanan terkurasi, manajemen jadwal terstruktur, dan rekanan vendor terpercaya.
                    </p>
                </div>

                <div>
                    <h3 class="font-display text-sm font-semibold text-brown mb-3">Navigasi Halaman</h3>
                    <ul class="space-y-2 text-xs">
                        <li><a href="{{ route('landing') }}" class="hover:text-brown hover:underline">Beranda</a></li>
                        <li><a href="{{ route('landing') }}#layanan" class="hover:text-brown hover:underline">Layanan Kami</a></li>
                        <li><a href="{{ route('landing') }}#paket" class="hover:text-brown hover:underline">Paket Wedding</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="font-display text-sm font-semibold text-brown mb-3">Eksplorasi & Akses</h3>
                    <ul class="space-y-2 text-xs">
                        <li><a href="{{ route('portfolios.gallery') }}" class="hover:text-brown hover:underline">Galeri Portofolio</a></li>
                        <li><a href="{{ route('vendors.catalog') }}" class="hover:text-brown hover:underline">Katalog Partner Vendor</a></li>
                        <li><a href="{{ route('register') }}" class="font-semibold text-gold-dark hover:underline">Daftar Akun Customer</a></li>
                        <li><a href="{{ route('login') }}" class="font-semibold text-gold-dark hover:underline">Masuk ke Portal Akun</a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-8 border-t border-champagne/40 pt-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs">
                <p>&copy; {{ date('Y') }} STARLA Wedding Organizer.</p>
                <p>Setiap detail, setiap momen, sempurna.</p>
            </div>
        </div>
    </footer>
</body>
</html>

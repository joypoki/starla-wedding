<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — STARLA Wedding Organizer</title>

    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-warm-white" x-data="{ sidebarOpen: false }">
    <!-- Mobile overlay -->
    <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 bg-black bg-opacity-30 z-20 lg:hidden" style="display: none;"></div>
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <x-sidebar class="z-30 lg:z-auto" />
        <div class="flex-1 flex flex-col">


    {{-- Top Bar --}}
    <header class="sticky top-0 z-30 border-b border-champagne bg-white/80 backdrop-blur-md">
        <div class="flex h-16 w-full items-center justify-between px-4 sm:px-6 lg:px-8">
        <!-- Mobile sidebar toggle -->
        <button @click="sidebarOpen = true" class="lg:hidden text-brown mr-3">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>


            {{-- User Menu --}}
            <div class="flex items-center gap-4" x-data="{ open: false }">
                <div class="text-right hidden sm:block">
                    <p class="text-sm font-medium text-brown">{{ Auth::user()->name }}</p>
                    <p class="text-xs text-brown-light">{{ Auth::user()->role->name }}</p>
                </div>

                <div class="relative">
                    <button @click="open = !open" class="flex items-center gap-2 rounded-lg border border-champagne-100 bg-champagne-50 px-3 py-2 text-sm font-medium text-brown transition-colors hover:bg-champagne">
                        <svg class="h-5 w-5 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                        </svg>
                        <svg class="h-4 w-4 text-brown-light transition-transform" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="open" @click.away="open = false"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="absolute right-0 mt-2 w-48 rounded-xl border border-champagne bg-white py-1 shadow-luxury"
                         style="display: none;">
                        <div class="border-b border-champagne px-4 py-2 sm:hidden">
                            <p class="text-sm font-medium text-brown">{{ Auth::user()->name }}</p>
                            <p class="text-xs text-brown-light">{{ Auth::user()->role->name }}</p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2 px-4 py-2.5 text-sm text-brown hover:bg-champagne-50 transition-colors">
                                <svg class="h-4 w-4 text-brown-light" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                                </svg>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- Main Content --}}
    <main class="flex-1 min-w-0 px-4 py-8 sm:px-6 lg:px-8">
        @yield('content')
    </main>
        </div>
    </div>

</body>
</html>

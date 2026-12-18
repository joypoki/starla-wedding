@extends('layouts.guest')

@section('title', 'Daftar Customer')

@section('content')
<div class="flex min-h-screen">

    {{-- Left Panel – Decorative (hidden on mobile) --}}
    <div class="hidden lg:flex lg:w-1/2 relative overflow-hidden items-center justify-center"
         style="background: linear-gradient(135deg, var(--color-brown-dark) 0%, var(--color-brown) 50%, var(--color-brown-light) 100%);">

        <div class="absolute -top-20 -left-20 h-80 w-80 rounded-full opacity-10"
             style="background-color: var(--color-gold);"></div>
        <div class="absolute -bottom-32 -right-32 h-96 w-96 rounded-full opacity-5"
             style="background-color: var(--color-champagne);"></div>
        <div class="absolute top-1/4 right-10 h-40 w-40 rounded-full opacity-5"
             style="background-color: var(--color-gold-light);"></div>

        <div class="relative z-10 max-w-md px-12 text-center">
            <div class="mx-auto mb-6 flex items-center justify-center gap-3">
                <span class="block h-px w-12" style="background-color: var(--color-gold-light);"></span>
                <svg class="h-5 w-5" style="color: var(--color-gold-light);" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 2l2.4 7.4H22l-6 4.6 2.3 7L12 16.4 5.7 21l2.3-7L2 9.4h7.6z"/>
                </svg>
                <span class="block h-px w-12" style="background-color: var(--color-gold-light);"></span>
            </div>

            <h1 class="font-display text-4xl font-bold tracking-wide"
                style="color: var(--color-champagne);">
                STARLA
            </h1>
            <p class="mt-2 text-lg font-light tracking-widest uppercase"
               style="color: var(--color-gold-light);">
                Wedding Organizer
            </p>

            <div class="mx-auto my-8 h-px w-24" style="background: linear-gradient(90deg, transparent, var(--color-gold-light), transparent);"></div>

            <p class="text-sm leading-relaxed"
               style="color: var(--color-champagne-100);">
                Buat akun Customer untuk memilih paket pernikahan, mengajukan booking, dan memantau progres persiapan hari istimewa Anda.
            </p>

            <div class="mx-auto mt-8 flex items-center justify-center gap-3">
                <span class="block h-px w-8" style="background-color: var(--color-gold-light); opacity: 0.5;"></span>
                <span class="block h-1.5 w-1.5 rounded-full" style="background-color: var(--color-gold-light); opacity: 0.5;"></span>
                <span class="block h-px w-8" style="background-color: var(--color-gold-light); opacity: 0.5;"></span>
            </div>
        </div>
    </div>

    {{-- Right Panel – Registration Form --}}
    <div class="flex w-full items-center justify-center px-6 py-12 lg:w-1/2"
         style="background-color: var(--color-warm-white);">
        <div class="w-full max-w-md">

            {{-- Mobile brand header --}}
            <div class="mb-8 text-center lg:hidden">
                <h1 class="font-display text-3xl font-bold" style="color: var(--color-brown);">STARLA</h1>
                <p class="mt-1 text-xs tracking-widest uppercase" style="color: var(--color-gold);">Wedding Organizer</p>
            </div>

            {{-- Card --}}
            <div class="rounded-2xl bg-white p-8 sm:p-10"
                 style="box-shadow: var(--shadow-luxury); border: 1px solid var(--color-champagne);">

                <div class="mb-7 text-center">
                    <h2 class="font-display text-2xl font-bold" style="color: var(--color-brown);">Daftar Akun Customer</h2>
                    <p class="mt-2 text-sm" style="color: var(--color-brown-light);">Lengkapi data diri Anda untuk mulai merencanakan pernikahan</p>
                </div>

                @if ($errors->any())
                    <div class="mb-6 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        <svg class="mt-0.5 h-4 w-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.034 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                        </svg>
                        <div>
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('register.store') }}" x-data="{ showPass: false, showConfirm: false }">
                    @csrf

                    <div class="mb-4">
                        <label for="name" class="form-label">Nama Lengkap <span class="text-red-500">*</span></label>
                        <input id="name"
                               name="name"
                               type="text"
                               value="{{ old('name') }}"
                               class="form-input"
                               placeholder="Contoh: Nadya Putri"
                               autocomplete="name"
                               required
                               autofocus>
                    </div>

                    <div class="mb-4">
                        <label for="email" class="form-label">Email <span class="text-red-500">*</span></label>
                        <input id="email"
                               name="email"
                               type="email"
                               value="{{ old('email') }}"
                               class="form-input"
                               placeholder="email@contoh.com"
                               autocomplete="email"
                               required>
                    </div>

                    <div class="mb-4">
                        <label for="phone" class="form-label">Nomor Telepon / WhatsApp <span class="text-red-500">*</span></label>
                        <input id="phone"
                               name="phone"
                               type="text"
                               value="{{ old('phone') }}"
                               class="form-input"
                               placeholder="081234567890"
                               autocomplete="tel"
                               required>
                    </div>

                    <div class="mb-4">
                        <label for="address" class="form-label">Alamat <span class="text-xs font-normal" style="color: var(--color-brown-light);">(Opsional)</span></label>
                        <textarea id="address"
                                  name="address"
                                  rows="2"
                                  class="form-input"
                                  placeholder="Alamat domisili Anda">{{ old('address') }}</textarea>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Password <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <input id="password"
                                   name="password"
                                   :type="showPass ? 'text' : 'password'"
                                   class="form-input pr-10"
                                   placeholder="Minimal 8 karakter"
                                   autocomplete="new-password"
                                   required>
                            <button type="button" @click="showPass = !showPass"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3.5"
                                    tabindex="-1">
                                <svg x-show="!showPass" class="h-4 w-4" style="color: var(--color-brown-light);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <svg x-show="showPass" class="h-4 w-4" style="color: var(--color-brown-light); display: none;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="mb-6">
                        <label for="password_confirmation" class="form-label">Konfirmasi Password <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <input id="password_confirmation"
                                   name="password_confirmation"
                                   :type="showConfirm ? 'text' : 'password'"
                                   class="form-input pr-10"
                                   placeholder="Ulangi password Anda"
                                   autocomplete="new-password"
                                   required>
                            <button type="button" @click="showConfirm = !showConfirm"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3.5"
                                    tabindex="-1">
                                <svg x-show="!showConfirm" class="h-4 w-4" style="color: var(--color-brown-light);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <svg x-show="showConfirm" class="h-4 w-4" style="color: var(--color-brown-light); display: none;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary w-full py-3 text-base">
                        Daftar Sekarang
                    </button>
                </form>

                <div class="mt-6 text-center text-sm" style="color: var(--color-brown-light);">
                    Sudah memiliki akun?
                    <a href="{{ route('login') }}" class="font-semibold hover:underline" style="color: var(--color-gold-dark);">
                        Masuk di sini
                    </a>
                </div>

                <div class="mt-5 border-t border-champagne/40 pt-5 text-center text-xs" style="color: var(--color-brown-light);">
                    <div class="flex flex-wrap justify-center gap-3">
                        <a href="{{ route('landing') }}" class="font-semibold hover:underline" style="color: var(--color-gold-dark);">Beranda</a>
                        <span>&bull;</span>
                        <a href="{{ route('portfolios.gallery') }}" class="font-semibold hover:underline" style="color: var(--color-gold-dark);">Galeri Portofolio</a>
                        <span>&bull;</span>
                        <a href="{{ route('vendors.catalog') }}" class="font-semibold hover:underline" style="color: var(--color-gold-dark);">Katalog Vendor</a>
                    </div>
                </div>
            </div>

            <p class="mt-8 text-center text-xs" style="color: var(--color-brown-light);">
                &copy; {{ date('Y') }} STARLA Wedding Organizer. All rights reserved.
            </p>
        </div>
    </div>

</div>
@endsection

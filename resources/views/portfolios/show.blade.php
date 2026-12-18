@extends('layouts.app')

@section('title', 'Detail Portofolio: ' . $portfolio->title)

@section('content')
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('portfolios.index') }}" class="hover:underline">Manajemen Portofolio</a> /
            <span class="text-brown font-medium">{{ $portfolio->title }}</span>
        </nav>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="page-title">{{ $portfolio->title }}</h1>
            <span class="badge badge-gold">{{ $portfolio->isPublished() ? 'Published' : 'Draft' }}</span>
            @if (! $portfolio->is_active)
                <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">Nonaktif</span>
            @endif
        </div>
    </div>

    <div class="flex flex-wrap gap-2 shrink-0">
        <a href="{{ route('portfolios.index') }}" class="btn-secondary">Kembali</a>
        @if ($portfolio->isPubliclyVisible())
            <a href="{{ route('portfolios.gallery.show', $portfolio) }}" class="btn-secondary">Pratinjau Publik</a>
        @endif
        <a href="{{ route('portfolios.edit', $portfolio) }}" class="btn-primary">Edit Portofolio</a>
        <form method="POST" action="{{ route('portfolios.toggle-status', $portfolio) }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn-secondary">
                {{ $portfolio->isPublished() ? 'Jadikan Draft' : 'Publikasikan' }}
            </button>
        </form>
    </div>
</div>

@if (session('status'))
    <div class="mb-6 rounded-xl border border-champagne bg-champagne/20 px-4 py-3 text-sm text-brown">
        {{ session('status') }}
    </div>
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 card overflow-hidden p-0">
        @if ($portfolio->image_url)
            <img src="{{ $portfolio->image_url }}" alt="{{ $portfolio->title }}" class="max-h-[460px] w-full object-cover">
        @else
            <div class="flex h-64 w-full flex-col items-center justify-center bg-ivory border-b border-champagne/40">
                <span class="font-display text-3xl font-bold text-gold-dark">STARLA</span>
                <span class="text-xs uppercase tracking-widest text-brown-light mt-1">Belum Ada Foto Portofolio</span>
            </div>
        @endif

        <div class="p-6 space-y-4">
            <h2 class="font-display text-xl font-semibold text-brown">Deskripsi Konsep</h2>
            <p class="text-sm text-brown-light leading-relaxed whitespace-pre-line">{{ $portfolio->description ?: 'Belum ada deskripsi.' }}</p>
        </div>
    </div>

    <div class="card space-y-4 h-fit text-sm">
        <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">Metadata Portofolio</h2>

        <div>
            <p class="text-xs text-brown-light">Slug</p>
            <p class="font-mono text-xs text-brown break-all">{{ $portfolio->slug }}</p>
        </div>
        <div>
            <p class="text-xs text-brown-light">Kategori</p>
            <p class="font-medium text-brown">{{ $portfolio->effectiveCategory() ?? '—' }}</p>
        </div>
        <div>
            <p class="text-xs text-brown-light">Vendor Terkait</p>
            @if ($portfolio->vendor)
                <a href="{{ route('vendors.show', $portfolio->vendor) }}" class="font-medium text-gold-dark hover:underline">
                    {{ $portfolio->vendor->name }}
                </a>
            @else
                <p class="text-brown-light">—</p>
            @endif
        </div>
        <div>
            <p class="text-xs text-brown-light">Lokasi</p>
            <p class="font-medium text-brown">{{ $portfolio->location ?: '—' }}</p>
        </div>
        <div>
            <p class="text-xs text-brown-light">Tanggal Acara</p>
            <p class="font-medium text-brown">{{ $portfolio->event_date ? $portfolio->event_date->translatedFormat('d M Y') : '—' }}</p>
        </div>
        <div>
            <p class="text-xs text-brown-light">Urutan Tampil</p>
            <p class="font-medium text-brown">#{{ $portfolio->sort_order }} @if($portfolio->is_featured) (Unggulan) @endif</p>
        </div>

        <div class="pt-3 border-t border-champagne/40 flex flex-col gap-2">
            <form method="POST" action="{{ route('portfolios.toggle-active', $portfolio) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn-secondary w-full">
                    {{ $portfolio->is_active ? 'Nonaktifkan Portofolio' : 'Aktifkan Kembali' }}
                </button>
            </form>

            <form method="POST" action="{{ route('portfolios.destroy', $portfolio) }}" onsubmit="return confirm('Hapus portofolio ini secara permanen?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger w-full">Hapus Portofolio</button>
            </form>
        </div>
    </div>
</div>
@endsection

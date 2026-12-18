@extends('layouts.app')

@section('title', 'Manajemen Portofolio')

@section('content')
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <span>Dashboard</span> / <span class="text-brown font-medium">Manajemen Portofolio</span>
        </nav>
        <h1 class="page-title">Manajemen Portofolio STARLA</h1>
        <p class="page-subtitle">Kelola hasil karya pernikahan, keterkaitan vendor, urutan galeri, dan status publikasi.</p>
    </div>

    <div class="flex flex-wrap gap-2 shrink-0">
        <a href="{{ route('portfolios.gallery') }}" class="btn-secondary">Lihat Galeri Publik</a>
        <a href="{{ route('portfolios.create') }}" class="btn-primary">+ Tambah Portofolio</a>
    </div>
</div>

@if (session('status'))
    <div class="mb-6 rounded-xl border border-champagne bg-champagne/20 px-4 py-3 text-sm text-brown">
        {{ session('status') }}
    </div>
@endif

@if (session('error'))
    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        {{ session('error') }}
    </div>
@endif

{{-- Portfolio Stats --}}
<div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
    <div class="stat-card !p-4">
        <div>
            <p class="text-xl font-bold font-display text-brown">{{ $stats['total'] }}</p>
            <p class="text-xs text-brown-light">Total Portofolio</p>
        </div>
    </div>
    <div class="stat-card !p-4">
        <div>
            <p class="text-xl font-bold font-display text-green-700">{{ $stats['published'] }}</p>
            <p class="text-xs text-brown-light">Dipublikasikan</p>
        </div>
    </div>
    <div class="stat-card !p-4">
        <div>
            <p class="text-xl font-bold font-display text-amber-700">{{ $stats['draft'] }}</p>
            <p class="text-xs text-brown-light">Draft</p>
        </div>
    </div>
    <div class="stat-card !p-4">
        <div>
            <p class="text-xl font-bold font-display text-brown-light">{{ $stats['inactive'] }}</p>
            <p class="text-xs text-brown-light">Dinonaktifkan</p>
        </div>
    </div>
    <div class="stat-card !p-4 col-span-2 sm:col-span-1">
        <div>
            <p class="text-xl font-bold font-display text-gold-dark">{{ $stats['featured'] }}</p>
            <p class="text-xs text-brown-light">Unggulan</p>
        </div>
    </div>
</div>

{{-- Filter Bar --}}
<div class="card mb-6">
    <form method="GET" action="{{ route('portfolios.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
        <input type="text"
               name="search"
               value="{{ $search }}"
               placeholder="Cari judul, lokasi, vendor..."
               class="form-input">

        <select name="category" class="form-input">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
            @endforeach
        </select>

        <select name="vendor_id" class="form-input">
            <option value="">Semua Vendor</option>
            @foreach ($vendors as $v)
                <option value="{{ $v->id }}" @selected((string) $vendorId === (string) $v->id)>{{ $v->name }}</option>
            @endforeach
        </select>

        <select name="status" class="form-input">
            <option value="">Semua Publikasi</option>
            <option value="published" @selected($status === 'published')>Published</option>
            <option value="draft" @selected($status === 'draft')>Draft</option>
        </select>

        <select name="active" class="form-input">
            <option value="">Aktif & Nonaktif</option>
            <option value="1" @selected($active === '1')>Hanya Aktif</option>
            <option value="0" @selected($active === '0')>Hanya Nonaktif</option>
        </select>

        <div class="flex gap-2">
            <button type="submit" class="btn-primary flex-1">Filter</button>
            <a href="{{ route('portfolios.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</div>

{{-- Table --}}
<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[820px]">
        <thead>
            <tr>
                <th>Urutan</th>
                <th>Portofolio</th>
                <th>Vendor</th>
                <th>Kategori</th>
                <th>Publikasi</th>
                <th>Aktif</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($portfolios as $portfolio)
                <tr>
                    <td class="text-sm font-medium text-brown-light">#{{ $portfolio->sort_order }}</td>
                    <td>
                        <div class="flex items-center gap-3">
                            @if ($portfolio->image_url)
                                <img src="{{ $portfolio->image_url }}" alt="{{ $portfolio->title }}" class="h-12 w-16 rounded-lg object-cover border border-champagne/50 shrink-0">
                            @else
                                <div class="h-12 w-16 rounded-lg bg-ivory flex items-center justify-center border border-champagne/50 text-[10px] text-brown-light shrink-0">
                                    NO IMG
                                </div>
                            @endif
                            <div class="min-w-0">
                                <p class="font-semibold text-brown truncate">
                                    {{ $portfolio->title }}
                                    @if ($portfolio->is_featured)
                                        <span class="ml-1 inline-block rounded bg-gold/20 px-1.5 py-0.5 text-[10px] font-semibold text-gold-dark">Unggulan</span>
                                    @endif
                                </p>
                                <p class="text-xs text-brown-light truncate">
                                    {{ $portfolio->location ?: 'Lokasi tidak dicantumkan' }}
                                    @if ($portfolio->event_date) • {{ $portfolio->event_date->translatedFormat('M Y') }} @endif
                                </p>
                            </div>
                        </div>
                    </td>
                    <td class="text-sm text-brown">{{ $portfolio->vendor?->name ?? '—' }}</td>
                    <td>
                        @if ($portfolio->effectiveCategory())
                            <span class="badge badge-gold">{{ $portfolio->effectiveCategory() }}</span>
                        @else
                            <span class="text-xs text-brown-light">—</span>
                        @endif
                    </td>
                    <td>
                        @if ($portfolio->isPublished())
                            <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">Published</span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">Draft</span>
                        @endif
                    </td>
                    <td>
                        @if ($portfolio->is_active)
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Aktif</span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">Nonaktif</span>
                        @endif
                    </td>
                    <td>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <a href="{{ route('portfolios.show', $portfolio) }}" class="font-medium text-gold-dark hover:underline">Detail</a>
                            <a href="{{ route('portfolios.edit', $portfolio) }}" class="font-medium text-brown hover:underline">Edit</a>

                            <form method="POST" action="{{ route('portfolios.toggle-status', $portfolio) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-brown-light hover:text-brown hover:underline">
                                    {{ $portfolio->isPublished() ? 'Jadikan Draft' : 'Publikasikan' }}
                                </button>
                            </form>

                            <form method="POST" action="{{ route('portfolios.toggle-active', $portfolio) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-brown-light hover:text-brown hover:underline">
                                    {{ $portfolio->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>

                            <form method="POST" action="{{ route('portfolios.destroy', $portfolio) }}" class="inline" onsubmit="return confirm('Hapus portofolio ini secara permanen?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-medium text-red-600 hover:underline">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="py-10 text-center text-brown-light">
                        Belum ada data portofolio yang sesuai dengan filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($portfolios->hasPages())
    <div class="mt-6">
        {{ $portfolios->links() }}
    </div>
@endif
@endsection

@extends('layouts.app')

@section('title', $isPlanner ? 'Vendor Event Saya' : 'Manajemen Vendor')

@section('content')
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <span>Dashboard</span> / <span class="text-brown font-medium">{{ $isPlanner ? 'Vendor Event Saya' : 'Manajemen Vendor' }}</span>
        </nav>
        <h1 class="page-title">{{ $isPlanner ? 'Vendor Event Saya' : 'Manajemen Vendor' }}</h1>
        <p class="page-subtitle">
            {{ $isPlanner
                ? 'Daftar vendor operasional yang ditugaskan pada event yang menjadi tanggung jawab Anda.'
                : 'Kelola partner vendor wedding, kategori layanan, status ketersediaan, serta integrasi portofolio dan event.' }}
        </p>
    </div>

    <div class="flex flex-wrap gap-2 shrink-0">
        @can('viewAny', \App\Models\Portfolio::class)
            <a href="{{ route('portfolios.index') }}" class="btn-secondary">Kelola Portofolio</a>
        @endcan
        @can('create', \App\Models\Vendor::class)
            <a href="{{ route('vendors.create') }}" class="btn-primary">+ Tambah Vendor</a>
        @endcan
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

{{-- Statistics Strip (Section J) --}}
@if (! $isPlanner)
    <div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-7">
        <div class="stat-card !p-4">
            <div>
                <p class="text-xl font-bold font-display text-brown">{{ $stats['total_vendors'] }}</p>
                <p class="text-xs text-brown-light">Total Vendor</p>
            </div>
        </div>
        <div class="stat-card !p-4">
            <div>
                <p class="text-xl font-bold font-display text-green-700">{{ $stats['active_vendors'] }}</p>
                <p class="text-xs text-brown-light">Vendor Aktif</p>
            </div>
        </div>
        <div class="stat-card !p-4">
            <div>
                <p class="text-xl font-bold font-display text-amber-700">{{ $stats['inactive_vendors'] }}</p>
                <p class="text-xs text-brown-light">Vendor Nonaktif</p>
            </div>
        </div>
        <div class="stat-card !p-4">
            <div>
                <p class="text-xl font-bold font-display text-gold-dark">{{ $stats['used_in_active_event'] }}</p>
                <p class="text-xs text-brown-light">Vendor Event Aktif</p>
            </div>
        </div>
        <div class="stat-card !p-4">
            <div>
                <p class="text-xl font-bold font-display text-brown">{{ $stats['total_portfolios'] }}</p>
                <p class="text-xs text-brown-light">Total Portofolio</p>
            </div>
        </div>
        <div class="stat-card !p-4">
            <div>
                <p class="text-xl font-bold font-display text-green-700">{{ $stats['published_portfolios'] }}</p>
                <p class="text-xs text-brown-light">Dipublikasikan</p>
            </div>
        </div>
        <div class="stat-card !p-4">
            <div>
                <p class="text-xl font-bold font-display text-brown-light">{{ $stats['draft_portfolios'] }}</p>
                <p class="text-xs text-brown-light">Portofolio Draft</p>
            </div>
        </div>
    </div>
@else
    <div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
        <div class="stat-card !p-4">
            <div>
                <p class="text-xl font-bold font-display text-brown">{{ $stats['total_vendors'] }}</p>
                <p class="text-xs text-brown-light">Vendor Event Saya</p>
            </div>
        </div>
        <div class="stat-card !p-4">
            <div>
                <p class="text-xl font-bold font-display text-green-700">{{ $stats['active_vendors'] }}</p>
                <p class="text-xs text-brown-light">Aktif</p>
            </div>
        </div>
        <div class="stat-card !p-4">
            <div>
                <p class="text-xl font-bold font-display text-amber-700">{{ $stats['inactive_vendors'] }}</p>
                <p class="text-xs text-brown-light">Nonaktif</p>
            </div>
        </div>
        <div class="stat-card !p-4">
            <div>
                <p class="text-xl font-bold font-display text-gold-dark">{{ $stats['used_in_active_event'] }}</p>
                <p class="text-xs text-brown-light">Di Event Aktif</p>
            </div>
        </div>
    </div>
@endif

{{-- Search & Filter --}}
<div class="card mb-6">
    <form method="GET" action="{{ route('vendors.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <input type="text"
               name="search"
               value="{{ $search }}"
               placeholder="Cari nama, kota, atau layanan vendor..."
               class="form-input">

        <select name="category" class="form-input">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
            @endforeach
        </select>

        <select name="status" class="form-input">
            <option value="">Semua Status</option>
            <option value="active" @selected($status === 'active')>Aktif</option>
            <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
        </select>

        <div class="flex gap-2">
            <button type="submit" class="btn-primary flex-1">Filter</button>
            <a href="{{ route('vendors.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</div>

{{-- Vendor Table --}}
<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[760px]">
        <thead>
            <tr>
                <th>Vendor</th>
                <th>Kategori</th>
                <th>Status</th>
                <th>Portofolio</th>
                <th>Event Terkait</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($vendors as $vendor)
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            @if ($vendor->image_url)
                                <img src="{{ $vendor->image_url }}" alt="{{ $vendor->name }}" class="h-12 w-12 rounded-lg object-cover border border-champagne/50 shrink-0">
                            @else
                                <div class="h-12 w-12 rounded-lg bg-ivory flex items-center justify-center border border-champagne/50 text-xs font-semibold text-gold-dark shrink-0">
                                    {{ strtoupper(substr($vendor->name, 0, 2)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <p class="font-semibold text-brown truncate">{{ $vendor->name }}</p>
                                <p class="text-xs text-brown-light truncate">{{ $vendor->city ?: ($vendor->contact_person ?: '—') }}</p>
                            </div>
                        </div>
                    </td>
                    <td>
                        @if ($vendor->category)
                            <span class="badge badge-gold">{{ $vendor->category }}</span>
                        @else
                            <span class="text-xs text-brown-light">—</span>
                        @endif
                    </td>
                    <td>
                        @if ($vendor->isActive())
                            <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">Aktif</span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">Nonaktif</span>
                        @endif
                    </td>
                    <td class="text-sm text-brown">{{ $vendor->portfolios_count }}</td>
                    <td class="text-sm text-brown">{{ $vendor->event_vendors_count }}</td>
                    <td>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('vendors.show', $vendor) }}" class="text-xs font-medium text-gold-dark hover:underline">Detail</a>

                            @can('update', $vendor)
                                <a href="{{ route('vendors.edit', $vendor) }}" class="text-xs font-medium text-brown hover:underline">Edit</a>
                            @endcan

                            @can('toggleStatus', $vendor)
                                <form method="POST" action="{{ route('vendors.toggle-status', $vendor) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-xs font-medium text-brown-light hover:text-brown hover:underline">
                                        {{ $vendor->isActive() ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            @endcan

                            @can('delete', $vendor)
                                <form method="POST" action="{{ route('vendors.destroy', $vendor) }}" class="inline" onsubmit="return confirm('Hapus vendor ini? Histori event akan tetap tersimpan aman.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-red-600 hover:underline">Hapus</button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="py-10 text-center text-brown-light">
                        Belum ada data vendor yang sesuai dengan kriteria pencarian.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($vendors->hasPages())
    <div class="mt-6">
        {{ $vendors->links() }}
    </div>
@endif
@endsection

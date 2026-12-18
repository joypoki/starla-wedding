@extends('layouts.app')

@section('title', 'Manajemen Paket Wedding')

@section('content')
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <span>Dashboard</span> / <span class="text-brown font-medium">Paket Wedding</span>
        </nav>
        <h1 class="page-title">Manajemen Paket Wedding</h1>
        <p class="page-subtitle">Kelola paket pernikahan, harga, kapasitas tamu, status katalog, dan layanan.</p>
    </div>
    @can('create', \App\Models\Package::class)
        <a href="{{ route('packages.create') }}" class="btn-primary shrink-0">
            + Tambah Paket
        </a>
    @endcan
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

{{-- Filter Bar --}}
<div class="card mb-6">
    <form method="GET" action="{{ route('packages.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <input type="text"
               name="search"
               value="{{ $search }}"
               placeholder="Cari nama atau deskripsi..."
               class="form-input">

        <select name="status" class="form-input">
            <option value="">Semua Status</option>
            <option value="active" @selected($status === 'active')>Aktif</option>
            <option value="draft" @selected($status === 'draft')>Draft</option>
            <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
        </select>

        <input type="number"
               name="min_price"
               value="{{ $minPrice }}"
               min="0"
               placeholder="Harga min (Rp)"
               class="form-input">

        <input type="number"
               name="max_price"
               value="{{ $maxPrice }}"
               min="0"
               placeholder="Harga max (Rp)"
               class="form-input">

        <div class="flex gap-2">
            <button type="submit" class="btn-primary flex-1">Filter</button>
            <a href="{{ route('packages.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</div>

{{-- Table --}}
<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[720px]">
        <thead>
            <tr>
                <th>Paket</th>
                <th>Harga</th>
                <th>Kapasitas</th>
                <th>Layanan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($packages as $package)
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            @if ($package->image_url)
                                <img src="{{ $package->image_url }}" alt="{{ $package->name }}" class="h-12 w-12 rounded-lg object-cover border border-champagne/50 shrink-0">
                            @else
                                <div class="h-12 w-12 rounded-lg bg-ivory flex items-center justify-center border border-champagne/50 text-xs text-brown-light shrink-0">
                                    STARLA
                                </div>
                            @endif
                            <div class="min-w-0">
                                <p class="font-semibold text-brown truncate">{{ $package->name }}</p>
                                <p class="text-xs text-brown-light truncate">{{ $package->slug }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="font-medium whitespace-nowrap">
                        Rp {{ number_format((float) $package->price, 0, ',', '.') }}
                    </td>
                    <td class="whitespace-nowrap">
                        {{ $package->guest_capacity ? $package->guest_capacity . ' tamu' : '—' }}
                    </td>
                    <td>
                        <span class="badge badge-gold">{{ $package->services_count }} layanan</span>
                    </td>
                    <td>
                        @if ($package->status === \App\Models\Package::STATUS_ACTIVE)
                            <span class="badge badge-success">Aktif</span>
                        @elseif ($package->status === \App\Models\Package::STATUS_DRAFT)
                            <span class="badge badge-warning">Draft</span>
                        @else
                            <span class="badge badge-danger">Nonaktif</span>
                        @endif
                    </td>
                    <td>
                        <div class="flex flex-wrap items-center gap-3">
                            <a href="{{ route('packages.show', $package) }}" class="text-sm text-gold-dark hover:underline">Detail</a>

                            @can('update', $package)
                                <a href="{{ route('packages.edit', $package) }}" class="text-sm text-brown hover:underline">Edit</a>
                            @endcan

                            @can('toggleStatus', $package)
                                <form method="POST" action="{{ route('packages.toggle-status', $package) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-sm text-brown-light hover:text-brown hover:underline">
                                        {{ $package->isActive() ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            @endcan

                            @can('delete', $package)
                                <form method="POST"
                                      action="{{ route('packages.destroy', $package) }}"
                                      onsubmit="return confirm('Hapus paket {{ addslashes($package->name) }}? Data riwayat transaksi tetap aman.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm text-red-600 hover:underline">Hapus</button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="py-10 text-center text-brown-light">
                        Belum ada paket wedding yang sesuai filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $packages->links() }}
</div>
@endsection

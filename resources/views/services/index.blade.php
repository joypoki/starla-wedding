@extends('layouts.app')

@section('title', 'Manajemen Layanan Wedding')

@section('content')
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <span>Dashboard</span> / <span class="text-brown font-medium">Layanan</span>
        </nav>
        <h1 class="page-title">Manajemen Layanan</h1>
        <p class="page-subtitle">Kelola layanan wedding yang dapat dimasukkan ke dalam paket pernikahan.</p>
    </div>
    @can('create', \App\Models\Service::class)
        <a href="{{ route('services.create') }}" class="btn-primary shrink-0">
            + Tambah Layanan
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
    <form method="GET" action="{{ route('services.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <input type="text"
               name="search"
               value="{{ $search }}"
               placeholder="Cari nama atau deskripsi layanan..."
               class="form-input">

        <select name="status" class="form-input">
            <option value="">Semua Status</option>
            <option value="active" @selected($status === 'active')>Aktif</option>
            <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
        </select>

        <div class="flex gap-2">
            <button type="submit" class="btn-primary flex-1">Filter</button>
            <a href="{{ route('services.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</div>

{{-- Table --}}
<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[640px]">
        <thead>
            <tr>
                <th>Layanan</th>
                <th>Harga Referensi</th>
                <th>Dipakai di Paket</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($services as $service)
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            @if ($service->image_url)
                                <img src="{{ $service->image_url }}" alt="{{ $service->name }}" class="h-10 w-10 rounded-lg object-cover border border-champagne/50 shrink-0">
                            @endif
                            <div class="min-w-0">
                                <p class="font-semibold text-brown">{{ $service->name }}</p>
                                @if ($service->description)
                                    <p class="text-xs text-brown-light truncate max-w-xs">{{ $service->description }}</p>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="font-medium whitespace-nowrap">
                        Rp {{ number_format((float) $service->price, 0, ',', '.') }}
                    </td>
                    <td>
                        <span class="badge badge-gold">{{ $service->packages_count }} paket</span>
                    </td>
                    <td>
                        @if ($service->is_active)
                            <span class="badge badge-success">Aktif</span>
                        @else
                            <span class="badge badge-danger">Nonaktif</span>
                        @endif
                    </td>
                    <td>
                        <div class="flex flex-wrap items-center gap-3">
                            <a href="{{ route('services.show', $service) }}" class="text-sm text-gold-dark hover:underline">Detail</a>

                            @can('update', $service)
                                <a href="{{ route('services.edit', $service) }}" class="text-sm text-brown hover:underline">Edit</a>
                            @endcan

                            @can('toggleStatus', $service)
                                <form method="POST" action="{{ route('services.toggle-status', $service) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-sm text-brown-light hover:text-brown hover:underline">
                                        {{ $service->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            @endcan

                            @can('delete', $service)
                                <form method="POST"
                                      action="{{ route('services.destroy', $service) }}"
                                      onsubmit="return confirm('Hapus layanan {{ addslashes($service->name) }}?');">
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
                    <td colspan="5" class="py-10 text-center text-brown-light">
                        Belum ada data layanan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $services->links() }}
</div>
@endsection

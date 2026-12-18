@extends('layouts.app')

@section('title', 'Detail Paket Wedding')

@section('content')
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('packages.index') }}" class="hover:underline">Paket Wedding</a> /
            <span class="text-brown font-medium">{{ $package->name }}</span>
        </nav>
        <h1 class="page-title">{{ $package->name }}</h1>
        <p class="page-subtitle">Slug: {{ $package->slug }}</p>
    </div>

    <div class="flex flex-wrap gap-2">
        @can('update', $package)
            <a href="{{ route('packages.edit', $package) }}" class="btn-primary">Edit Paket</a>
        @endcan
        <a href="{{ route('packages.index') }}" class="btn-secondary">Kembali</a>
    </div>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        <div class="card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-champagne/40 pb-3">
                <div>
                    <p class="text-xs uppercase tracking-wider text-brown-light">Harga Paket</p>
                    <p class="font-display text-2xl font-bold text-brown">
                        Rp {{ number_format((float) $package->price, 0, ',', '.') }}
                    </p>
                </div>
                <div>
                    @if ($package->status === \App\Models\Package::STATUS_ACTIVE)
                        <span class="badge badge-success">Aktif</span>
                    @elseif ($package->status === \App\Models\Package::STATUS_DRAFT)
                        <span class="badge badge-warning">Draft</span>
                    @else
                        <span class="badge badge-danger">Nonaktif</span>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                <div>
                    <span class="text-brown-light">Kapasitas Tamu:</span>
                    <span class="font-medium text-brown">{{ $package->guest_capacity ? $package->guest_capacity . ' orang' : 'Fleksibel' }}</span>
                </div>
                <div>
                    <span class="text-brown-light">Jumlah Layanan:</span>
                    <span class="font-medium text-brown">{{ $package->services->count() }} layanan</span>
                </div>
            </div>

            <div>
                <h3 class="text-sm font-semibold text-brown mb-1">Deskripsi</h3>
                <p class="text-sm leading-relaxed text-brown-light whitespace-pre-line">
                    {{ $package->description ?: 'Tidak ada deskripsi tambahan.' }}
                </p>
            </div>
        </div>

        <div class="card">
            <h2 class="font-display text-lg font-semibold text-brown mb-4">Daftar Layanan Termasuk</h2>
            @if ($package->services->isEmpty())
                <p class="text-sm text-brown-light">Belum ada layanan yang ditautkan ke paket ini.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="table-luxury w-full">
                        <thead>
                            <tr>
                                <th>Nama Layanan</th>
                                <th>Qty</th>
                                <th>Status</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($package->services as $srv)
                                <tr>
                                    <td class="font-medium">{{ $srv->name }}</td>
                                    <td>{{ $srv->pivot->quantity }}</td>
                                    <td>
                                        @if ($srv->is_active)
                                            <span class="badge badge-success">Aktif</span>
                                        @else
                                            <span class="badge badge-danger">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td class="text-brown-light">{{ $srv->pivot->notes ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div>
        <div class="card">
            <h2 class="font-display text-lg font-semibold text-brown mb-3">Foto Paket</h2>
            @if ($package->image_url)
                <img src="{{ $package->image_url }}" alt="{{ $package->name }}" class="w-full rounded-lg object-cover border border-champagne/50">
            @else
                <div class="flex h-48 items-center justify-center rounded-lg border border-dashed border-champagne bg-ivory text-sm text-brown-light">
                    Tidak ada foto paket
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

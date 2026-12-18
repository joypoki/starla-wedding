@extends('layouts.app')

@section('title', 'Detail Layanan')

@section('content')
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('services.index') }}" class="hover:underline">Layanan</a> /
            <span class="text-brown font-medium">{{ $service->name }}</span>
        </nav>
        <h1 class="page-title">{{ $service->name }}</h1>
    </div>

    <div class="flex flex-wrap gap-2">
        @can('update', $service)
            <a href="{{ route('services.edit', $service) }}" class="btn-primary">Edit Layanan</a>
        @endcan
        <a href="{{ route('services.index') }}" class="btn-secondary">Kembali</a>
    </div>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        <div class="card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-champagne/40 pb-3">
                <div>
                    <p class="text-xs uppercase tracking-wider text-brown-light">Harga Referensi</p>
                    <p class="font-display text-2xl font-bold text-brown">
                        Rp {{ number_format((float) $service->price, 0, ',', '.') }}
                    </p>
                </div>
                <div>
                    @if ($service->is_active)
                        <span class="badge badge-success">Aktif</span>
                    @else
                        <span class="badge badge-danger">Nonaktif</span>
                    @endif
                </div>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-brown mb-1">Deskripsi</h2>
                <p class="text-sm leading-relaxed text-brown-light whitespace-pre-line">
                    {{ $service->description ?: 'Tidak ada deskripsi tambahan.' }}
                </p>
            </div>
        </div>

        <div class="card">
            <h2 class="font-display text-lg font-semibold text-brown mb-3">Digunakan pada Paket</h2>
            @if ($service->packages->isEmpty())
                <p class="text-sm text-brown-light">Layanan ini belum terhubung dengan paket mana pun.</p>
            @else
                <ul class="divide-y divide-champagne/40 text-sm">
                    @foreach ($service->packages as $pkg)
                        <li class="py-2.5 flex items-center justify-between gap-2">
                            <div>
                                <a href="{{ route('packages.show', $pkg) }}" class="font-medium text-brown hover:underline">
                                    {{ $pkg->name }}
                                </a>
                                <p class="text-xs text-brown-light">Qty: {{ $pkg->pivot->quantity }}</p>
                            </div>
                            <span class="badge {{ $pkg->isActive() ? 'badge-success' : 'badge-warning' }}">
                                {{ ucfirst($pkg->status) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div>
        <div class="card">
            <h2 class="font-display text-lg font-semibold text-brown mb-3">Foto Layanan</h2>
            @if ($service->image_url)
                <img src="{{ $service->image_url }}" alt="{{ $service->name }}" class="w-full rounded-lg object-cover border border-champagne/50">
            @else
                <div class="flex h-48 items-center justify-center rounded-lg border border-dashed border-champagne bg-ivory text-sm text-brown-light">
                    Tidak ada foto layanan
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Detail Vendor: ' . $vendor->name)

@section('content')
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('vendors.index') }}" class="hover:underline">{{ $isPlanner ? 'Vendor Event Saya' : 'Manajemen Vendor' }}</a> /
            <span class="text-brown font-medium">{{ $vendor->name }}</span>
        </nav>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="page-title">{{ $vendor->name }}</h1>
            @if ($vendor->category)
                <span class="badge badge-gold">{{ $vendor->category }}</span>
            @endif
            @if ($vendor->isActive())
                <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">Aktif</span>
            @else
                <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">Nonaktif</span>
            @endif
        </div>
    </div>

    <div class="flex flex-wrap gap-2 shrink-0">
        <a href="{{ route('vendors.index') }}" class="btn-secondary">Kembali</a>
        @can('update', $vendor)
            <a href="{{ route('vendors.edit', $vendor) }}" class="btn-primary">Edit Vendor</a>
        @endcan
        @can('toggleStatus', $vendor)
            <form method="POST" action="{{ route('vendors.toggle-status', $vendor) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn-secondary">
                    {{ $vendor->isActive() ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
            </form>
        @endcan
    </div>
</div>

@if (session('status'))
    <div class="mb-6 rounded-xl border border-champagne bg-champagne/20 px-4 py-3 text-sm text-brown">
        {{ session('status') }}
    </div>
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="space-y-6">
        <div class="card overflow-hidden p-0">
            @if ($vendor->image_url)
                <img src="{{ $vendor->image_url }}" alt="{{ $vendor->name }}" class="h-56 w-full object-cover">
            @else
                <div class="flex h-48 w-full flex-col items-center justify-center bg-ivory border-b border-champagne/40">
                    <span class="font-display text-2xl font-bold text-gold-dark">STARLA</span>
                    <span class="text-xs uppercase tracking-widest text-brown-light mt-1">Partner Vendor</span>
                </div>
            @endif

            <div class="p-5 space-y-3 text-sm">
                <div>
                    <p class="text-xs text-brown-light">Kota / Area</p>
                    <p class="font-medium text-brown">{{ $vendor->city ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-brown-light">Website</p>
                    @if ($vendor->website)
                        <a href="{{ $vendor->website }}" target="_blank" rel="noopener noreferrer" class="font-medium text-gold-dark hover:underline break-all">{{ $vendor->website }}</a>
                    @else
                        <p class="text-brown-light">—</p>
                    @endif
                </div>
                @if (! $isPlanner || $vendor->is_contact_public)
                    <div>
                        <p class="text-xs text-brown-light">PIC / Kontak</p>
                        <p class="font-medium text-brown">{{ $vendor->contact_person ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-brown-light">Telepon</p>
                        <p class="font-medium text-brown">{{ $vendor->phone ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-brown-light">Email</p>
                        <p class="font-medium text-brown break-all">{{ $vendor->email ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-brown-light">Alamat</p>
                        <p class="text-brown">{{ $vendor->address ?: '—' }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="lg:col-span-2 space-y-6">
        <div class="card space-y-4">
            <div>
                <h2 class="font-display text-lg font-semibold text-brown mb-1">Deskripsi Vendor</h2>
                <p class="text-sm text-brown-light whitespace-pre-line">{{ $vendor->description ?: 'Belum ada deskripsi vendor.' }}</p>
            </div>
            <div class="pt-3 border-t border-champagne/40">
                <h2 class="font-display text-lg font-semibold text-brown mb-1">Layanan yang Disediakan</h2>
                <p class="text-sm text-brown-light whitespace-pre-line">{{ $vendor->services_offered ?: 'Belum ada rincian layanan.' }}</p>
            </div>
        </div>

        {{-- Associated Event Assignments --}}
        <div class="card">
            <h2 class="font-display text-lg font-semibold text-brown mb-4">
                {{ $isPlanner ? 'Event Anda yang Menggunakan Vendor Ini' : 'Riwayat Penugasan pada Event' }}
            </h2>
            <div class="overflow-x-auto">
                <table class="table-luxury w-full">
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Tanggal</th>
                            <th>Cakupan Layanan</th>
                            <th>Status Penugasan</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($vendor->eventVendors as $ev)
                            <tr>
                                <td class="font-medium text-brown">{{ $ev->event?->event_name ?? '—' }}</td>
                                <td class="text-xs text-brown-light">{{ $ev->event?->start_date?->translatedFormat('d M Y') ?? '—' }}</td>
                                <td class="text-xs text-brown-light">{{ $ev->service_description ?: '—' }}</td>
                                <td><span class="badge badge-gold">{{ ucfirst($ev->status) }}</span></td>
                                <td>
                                    @if ($ev->event)
                                        <a href="{{ route('events.show', ['event' => $ev->event, 'tab' => 'vendors']) }}" class="text-xs text-gold-dark hover:underline">Buka Event</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-brown-light py-6">Vendor ini belum ditugaskan pada event apa pun.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Portfolios --}}
        @php
            $portfolioList = $isPlanner ? $vendor->publishedPortfolios : $vendor->portfolios;
        @endphp
        <div class="card">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-display text-lg font-semibold text-brown">Portofolio Terkait</h2>
                @can('create', \App\Models\Portfolio::class)
                    <a href="{{ route('portfolios.create', ['vendor_id' => $vendor->id]) }}" class="text-xs font-medium text-gold-dark hover:underline">+ Tambah Portofolio</a>
                @endcan
            </div>

            @if ($portfolioList->isEmpty())
                <p class="text-sm text-brown-light">Belum ada portofolio terkait untuk vendor ini.</p>
            @else
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($portfolioList as $p)
                        <div class="rounded-xl border border-champagne/50 bg-ivory/40 overflow-hidden flex flex-col">
                            @if ($p->image_url)
                                <img src="{{ $p->image_url }}" alt="{{ $p->title }}" class="h-36 w-full object-cover">
                            @endif
                            <div class="p-3 flex-1 flex flex-col justify-between">
                                <div>
                                    <p class="font-semibold text-sm text-brown">{{ $p->title }}</p>
                                    <p class="text-xs text-brown-light mt-0.5">{{ $p->effectiveCategory() ?? '—' }}</p>
                                </div>
                                <div class="mt-3 flex items-center justify-between text-xs">
                                    <span class="badge badge-gold">{{ ucfirst($p->status) }}</span>
                                    @if (! $isPlanner)
                                        <a href="{{ route('portfolios.show', $p) }}" class="text-gold-dark hover:underline">Detail</a>
                                    @elseif ($p->isPubliclyVisible())
                                        <a href="{{ route('portfolios.gallery.show', $p) }}" class="text-gold-dark hover:underline">Lihat Galeri</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

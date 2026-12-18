@extends('layouts.app')

@section('title', 'Detail Booking ' . $booking->booking_code)

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('bookings.index') }}" class="hover:underline">Manajemen Booking</a> /
            <span class="text-brown font-medium">{{ $booking->booking_code }}</span>
        </nav>
        <h1 class="page-title">Detail Booking {{ $booking->booking_code }}</h1>
        <p class="page-subtitle">Diajukan pada {{ $booking->created_at->translatedFormat('d F Y, H:i') }}</p>
    </div>
    <a href="{{ route('bookings.index') }}" class="btn-secondary shrink-0">Kembali</a>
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

@if ($errors->any())
    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        {{-- Informasi Booking & Customer --}}
        <div class="card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-champagne/40 pb-3">
                <div>
                    <p class="text-xs uppercase tracking-wider text-brown-light">Paket Dipesan (Snapshot)</p>
                    <h2 class="font-display text-xl font-bold text-brown">{{ $booking->package_name_snapshot }}</h2>
                </div>
                <span class="badge {{ $booking->status === \App\Models\Booking::STATUS_CONFIRMED ? 'badge-success' : ($booking->status === \App\Models\Booking::STATUS_REJECTED ? 'badge-danger' : 'badge-warning') }}">
                    {{ $booking->statusLabel() }}
                </span>
            </div>

            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                @if (Auth::user()->isSuperAdmin() || Auth::user()->isAdmin())
                    <div>
                        <dt class="text-brown-light">Nama Customer</dt>
                        <dd class="font-medium text-brown">{{ $booking->customer?->user?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-brown-light">Email & Telepon Customer</dt>
                        <dd class="font-medium text-brown">
                            {{ $booking->customer?->user?->email ?? '—' }}
                            @if ($booking->customer?->user?->phone)
                                · {{ $booking->customer->user->phone }}
                            @endif
                        </dd>
                    </div>
                @endif
                <div>
                    <dt class="text-brown-light">Nama Pasangan</dt>
                    <dd class="font-medium text-brown">{{ $booking->partner_name ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-brown-light">Harga Snapshot Paket</dt>
                    <dd class="font-display text-lg font-bold text-gold-dark">
                        Rp {{ number_format((float) $booking->package_price_snapshot, 0, ',', '.') }}
                    </dd>
                </div>
                <div>
                    <dt class="text-brown-light">Tanggal & Waktu Acara</dt>
                    <dd class="font-medium text-brown">
                        {{ $booking->event_date->translatedFormat('d F Y') }}
                        @if ($booking->event_time) · {{ $booking->event_time->format('H:i') }} @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-brown-light">Perkiraan Jumlah Tamu</dt>
                    <dd class="font-medium text-brown">{{ $booking->guest_count }} orang</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-brown-light">Lokasi Acara</dt>
                    <dd class="font-medium text-brown">{{ $booking->event_location }}</dd>
                </div>
                @if ($booking->notes)
                    <div class="sm:col-span-2">
                        <dt class="text-brown-light">Catatan Customer</dt>
                        <dd class="text-brown">{{ $booking->notes }}</dd>
                    </div>
                @endif
                @if ($booking->rejection_reason)
                    <div class="sm:col-span-2 rounded-lg border border-red-200 bg-red-50 p-3 text-red-700">
                        <dt class="font-semibold">Alasan Penolakan</dt>
                        <dd class="mt-0.5">{{ $booking->rejection_reason }}</dd>
                    </div>
                @endif
                @if ($booking->cancellation_reason)
                    <div class="sm:col-span-2 rounded-lg border border-gray-200 bg-gray-50 p-3 text-gray-700">
                        <dt class="font-semibold">Alasan Pembatalan</dt>
                        <dd class="mt-0.5">{{ $booking->cancellation_reason }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        {{-- Layanan Snapshot --}}
        <div class="card">
            <h2 class="font-display text-lg font-semibold text-brown mb-4">Layanan Dipesan (Snapshot)</h2>
            @if ($booking->bookingItems->isEmpty())
                <p class="text-sm text-brown-light">Tidak ada item layanan tercatat.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="table-luxury w-full">
                        <thead>
                            <tr>
                                <th>Layanan</th>
                                <th>Qty</th>
                                <th>Harga Referensi</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($booking->bookingItems as $item)
                                <tr>
                                    <td class="font-medium">{{ $item->item_name }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                                    <td>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="space-y-6">
        @if (Auth::user()->isSuperAdmin() || Auth::user()->isAdmin())
            @if ($booking->invoice)
                <div class="card-luxury space-y-3">
                    <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                        Invoice Terkait
                    </h2>
                    <div class="text-sm space-y-1">
                        <p><span class="text-brown-light">No. Invoice:</span> <span class="font-semibold">{{ $booking->invoice->invoice_number }}</span></p>
                        <p><span class="text-brown-light">Status:</span> <span class="badge badge-gold">{{ $booking->invoice->statusLabel() }}</span></p>
                        <p><span class="text-brown-light">Sisa:</span> <span class="font-bold text-gold-dark">Rp {{ number_format((float) $booking->invoice->remainingAmount(), 0, ',', '.') }}</span></p>
                    </div>
                    <a href="{{ route('invoices.show', $booking->invoice) }}" class="btn-primary w-full">
                        Kelola Invoice
                    </a>
                </div>
            @elseif ($booking->status === \App\Models\Booking::STATUS_CONFIRMED)
                <div class="card space-y-3">
                    <h2 class="font-display text-lg font-semibold text-brown">Penerbitan Invoice</h2>
                    <form method="POST" action="{{ route('invoices.generate', $booking) }}">
                        @csrf
                        <button type="submit" class="btn-primary w-full">Terbitkan Invoice</button>
                    </form>
                </div>
            @endif

            @if ($booking->event)
                <div class="card space-y-3">
                    <h2 class="font-display text-lg font-semibold text-brown">Wedding Journey Event</h2>
                    <p class="text-xs text-brown-light">Status: <strong>{{ $booking->event->statusLabel() }}</strong> ({{ $booking->event->progress }}%)</p>
                    <a href="{{ route('events.show', $booking->event) }}" class="btn-secondary w-full">Kelola Event</a>
                </div>
            @elseif ($booking->status === \App\Models\Booking::STATUS_CONFIRMED)
                <div class="card space-y-3">
                    <h2 class="font-display text-lg font-semibold text-brown">Operasional Event</h2>
                    <form method="POST" action="{{ route('events.generate', $booking) }}">
                        @csrf
                        <button type="submit" class="btn-secondary w-full">Buat Event Operasional</button>
                    </form>
                </div>
            @endif
        @endif

        {{-- Pemrosesan Status Booking (Admin / Super Admin) --}}
        @can('updateStatus', $booking)
            <div class="card space-y-4" x-data="{ targetStatus: '{{ old('status', \App\Models\Booking::STATUS_CONFIRMED) }}' }">
                <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                    Proses Pengajuan Booking
                </h2>

                <form method="POST"
                      action="{{ route('bookings.update-status', $booking) }}"
                      onsubmit="return confirm('Simpan perubahan status booking {{ $booking->booking_code }}?');"
                      class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="status" class="form-label">Tindakan / Status Baru</label>
                        <select id="status" name="status" x-model="targetStatus" class="form-input" required>
                            @foreach ($booking->allowedAdminTransitions() as $allowedStatus)
                                <option value="{{ $allowedStatus }}">
                                    {{ \App\Models\Booking::statusLabels()[$allowedStatus] ?? $allowedStatus }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="reason" class="form-label">
                            Alasan / Catatan
                            <span x-show="targetStatus === '{{ \App\Models\Booking::STATUS_REJECTED }}'" class="text-red-500">* (Wajib saat menolak)</span>
                        </label>
                        <textarea id="reason"
                                  name="reason"
                                  rows="3"
                                  class="form-input"
                                  :required="targetStatus === '{{ \App\Models\Booking::STATUS_REJECTED }}'"
                                  placeholder="Tulis catatan verifikasi atau alasan penolakan...">{{ old('reason') }}</textarea>
                    </div>

                    <button type="submit" class="btn-primary w-full">Simpan Keputusan</button>
                </form>
            </div>
        @endcan

        {{-- Histori Perubahan Status --}}
        <div class="card space-y-3">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                Histori Perubahan Status
            </h2>
            <ul class="space-y-3 text-xs">
                @forelse ($booking->statusHistories as $history)
                    <li class="border-l-2 border-gold pl-3">
                        <p class="font-semibold text-brown">
                            {{ $history->from_status ? ((\App\Models\Booking::statusLabels()[$history->from_status] ?? $history->from_status) . ' → ') : '' }}
                            {{ \App\Models\Booking::statusLabels()[$history->to_status] ?? $history->to_status }}
                        </p>
                        @if ($history->notes)
                            <p class="text-brown-light">{{ $history->notes }}</p>
                        @endif
                        <p class="text-[11px] text-brown-light mt-0.5">
                            Oleh: {{ $history->actor?->name ?? 'Sistem' }} · {{ $history->created_at->translatedFormat('d M Y, H:i') }}
                        </p>
                    </li>
                @empty
                    <li class="text-brown-light">Belum ada histori status.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection

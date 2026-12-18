@extends('layouts.app')

@section('title', 'Detail Booking ' . $booking->booking_code)

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('customer.bookings.index') }}" class="hover:underline">Booking Saya</a> /
            <span class="text-brown font-medium">{{ $booking->booking_code }}</span>
        </nav>
        <h1 class="page-title">Detail Booking {{ $booking->booking_code }}</h1>
    </div>
    <a href="{{ route('customer.bookings.index') }}" class="btn-secondary shrink-0">Kembali</a>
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

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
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

            @if ($booking->rejection_reason)
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <p class="font-semibold">Alasan Penolakan:</p>
                    <p class="mt-1">{{ $booking->rejection_reason }}</p>
                </div>
            @endif

            @if ($booking->cancellation_reason)
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm text-gray-700">
                    <p class="font-semibold">Catatan Pembatalan:</p>
                    <p class="mt-1">{{ $booking->cancellation_reason }}</p>
                </div>
            @endif

            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                <div>
                    <dt class="text-brown-light">Harga Snapshot Paket</dt>
                    <dd class="font-display text-lg font-bold text-gold-dark">
                        Rp {{ number_format((float) $booking->package_price_snapshot, 0, ',', '.') }}
                    </dd>
                </div>
                <div>
                    <dt class="text-brown-light">Tanggal Pengajuan</dt>
                    <dd class="font-medium text-brown">{{ $booking->created_at->translatedFormat('d F Y, H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-brown-light">Nama Pasangan</dt>
                    <dd class="font-medium text-brown">{{ $booking->partner_name ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-brown-light">Tanggal & Waktu Acara</dt>
                    <dd class="font-medium text-brown">
                        {{ $booking->event_date->translatedFormat('d F Y') }}
                        @if ($booking->event_time) · {{ $booking->event_time->format('H:i') }} @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-brown-light">Jumlah Tamu</dt>
                    <dd class="font-medium text-brown">{{ $booking->guest_count }} orang</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-brown-light">Lokasi Acara</dt>
                    <dd class="font-medium text-brown">{{ $booking->event_location }}</dd>
                </div>
                @if ($booking->notes)
                    <div class="sm:col-span-2">
                        <dt class="text-brown-light">Catatan Anda</dt>
                        <dd class="text-brown">{{ $booking->notes }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        {{-- Layanan Snapshot --}}
        <div class="card">
            <h2 class="font-display text-lg font-semibold text-brown mb-4">Layanan dalam Paket (Saat Pemesanan)</h2>
            @if ($booking->bookingItems->isEmpty())
                <p class="text-sm text-brown-light">Tidak ada rincian item layanan tambahan.</p>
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
        @if ($booking->invoice)
            <div class="card-luxury space-y-3">
                <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                    Tagihan & Invoice
                </h2>
                <div class="text-sm space-y-1">
                    <p><span class="text-brown-light">No. Invoice:</span> <span class="font-semibold">{{ $booking->invoice->invoice_number }}</span></p>
                    <p><span class="text-brown-light">Status:</span> <span class="badge badge-gold">{{ $booking->invoice->statusLabel() }}</span></p>
                    <p><span class="text-brown-light">Sisa Tagihan:</span> <span class="font-bold text-gold-dark">Rp {{ number_format((float) $booking->invoice->remainingAmount(), 0, ',', '.') }}</span></p>
                </div>
                <a href="{{ route('customer.invoices.show', $booking->invoice) }}" class="btn-primary w-full">
                    Lihat Invoice & Pembayaran
                </a>
            </div>
        @endif

        @can('cancel', $booking)
            <div class="card space-y-4">
                <h2 class="font-display text-lg font-semibold text-brown">Batalkan Pengajuan</h2>
                <p class="text-xs text-brown-light">
                    Pengajuan yang masih berstatus <strong>Menunggu Verifikasi</strong> dapat dibatalkan kapan saja sebelum diproses Admin.
                </p>
                <form method="POST"
                      action="{{ route('customer.bookings.cancel', $booking) }}"
                      onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pengajuan booking ini?');"
                      class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="cancellation_reason" class="form-label">Alasan Pembatalan (Opsional)</label>
                        <textarea id="cancellation_reason" name="cancellation_reason" rows="2" class="form-input" placeholder="Perubahan jadwal atau kebutuhan..."></textarea>
                    </div>
                    <button type="submit" class="btn-danger w-full">Batalkan Pengajuan</button>
                </form>
            </div>
        @endcan

        <div class="card space-y-3">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                Histori Status
            </h2>
            <ul class="space-y-3 text-xs">
                @forelse ($booking->statusHistories as $history)
                    <li class="border-l-2 border-gold pl-3">
                        <p class="font-semibold text-brown">
                            {{ \App\Models\Booking::statusLabels()[$history->to_status] ?? $history->to_status }}
                        </p>
                        <p class="text-brown-light">{{ $history->notes }}</p>
                        <p class="text-[11px] text-brown-light mt-0.5">
                            {{ $history->created_at->translatedFormat('d M Y, H:i') }}
                        </p>
                    </li>
                @empty
                    <li class="text-brown-light">Belum ada catatan perubahan status.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection

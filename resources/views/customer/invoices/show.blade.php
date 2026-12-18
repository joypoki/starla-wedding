@extends('layouts.app')

@section('title', 'Detail Invoice ' . $invoice->invoice_number)

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('customer.invoices.index') }}" class="hover:underline">Invoice Saya</a> /
            <span class="text-brown font-medium">{{ $invoice->invoice_number }}</span>
        </nav>
        <h1 class="page-title">Invoice {{ $invoice->invoice_number }}</h1>
        <p class="page-subtitle">Booking {{ $invoice->booking?->booking_code }} · Jatuh tempo {{ $invoice->due_date?->translatedFormat('d F Y') }}</p>
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('customer.invoices.print', $invoice) }}" target="_blank" class="btn-secondary">Cetak Invoice</a>
        @if ($invoice->isPayable())
            <a href="{{ route('customer.invoices.pay', $invoice) }}" class="btn-primary">Bayar Sekarang</a>
        @endif
        <a href="{{ route('customer.invoices.index') }}" class="btn-secondary">Kembali</a>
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

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        {{-- Rincian Tagihan --}}
        <div class="card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-champagne/40 pb-3">
                <div>
                    <p class="text-xs uppercase tracking-wider text-brown-light">Paket Wedding</p>
                    <h2 class="font-display text-xl font-bold text-brown">{{ $invoice->booking?->package_name_snapshot }}</h2>
                </div>
                <span class="badge {{ $invoice->status === \App\Models\Invoice::STATUS_PAID ? 'badge-success' : ($invoice->status === \App\Models\Invoice::STATUS_CANCELLED ? 'badge-danger' : 'badge-warning') }}">
                    {{ $invoice->statusLabel() }}
                </span>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 rounded-xl border border-champagne/50 bg-ivory/60 p-4 text-sm">
                <div>
                    <p class="text-xs text-brown-light">Total Tagihan</p>
                    <p class="font-display text-lg font-bold text-brown">Rp {{ number_format((float) $invoice->total_amount, 0, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-xs text-brown-light">Pembayaran Terverifikasi</p>
                    <p class="font-display text-lg font-bold text-green-700">Rp {{ number_format((float) $invoice->verifiedPaidAmount(), 0, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-xs text-brown-light">Sisa Tagihan</p>
                    <p class="font-display text-lg font-bold text-gold-dark">Rp {{ number_format((float) $invoice->remainingAmount(), 0, ',', '.') }}</p>
                </div>
            </div>

            @if ($invoice->pendingPaidCents() > 0)
                <p class="text-xs text-amber-700">
                    Sedang menunggu verifikasi: <strong>Rp {{ number_format((float) $invoice->pendingAmount(), 0, ',', '.') }}</strong>.
                </p>
            @endif

            @if ($invoice->cancellation_reason)
                <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                    <p class="font-semibold">Invoice Dibatalkan:</p>
                    <p>{{ $invoice->cancellation_reason }}</p>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 text-sm pt-2">
                <div><span class="text-brown-light">Tanggal Terbit:</span> {{ ($invoice->issued_at ?? $invoice->created_at)->translatedFormat('d F Y') }}</div>
                <div><span class="text-brown-light">Tanggal Acara:</span> {{ $invoice->booking?->event_date?->translatedFormat('d F Y') }}</div>
                <div class="sm:col-span-2"><span class="text-brown-light">Lokasi:</span> {{ $invoice->booking?->event_location }}</div>
            </div>
        </div>

        {{-- Rincian Layanan --}}
        <div class="card">
            <h2 class="font-display text-lg font-semibold text-brown mb-3">Rincian Layanan dalam Paket</h2>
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
                        @forelse ($invoice->booking?->bookingItems ?? [] as $item)
                            <tr>
                                <td class="font-medium">{{ $item->item_name }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                                <td>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-brown-light text-center">Tidak ada rincian layanan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Riwayat Transaksi Pembayaran --}}
        <div class="card">
            <h2 class="font-display text-lg font-semibold text-brown mb-3">Riwayat Pembayaran Invoice Ini</h2>
            <div class="overflow-x-auto">
                <table class="table-luxury w-full">
                    <thead>
                        <tr>
                            <th>Kode Pembayaran</th>
                            <th>Tanggal</th>
                            <th>Nominal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoice->payments as $payment)
                            <tr>
                                <td class="font-semibold">{{ $payment->payment_code }}</td>
                                <td class="whitespace-nowrap">{{ $payment->payment_date->translatedFormat('d M Y H:i') }}</td>
                                <td class="whitespace-nowrap">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge {{ $payment->isVerified() ? 'badge-success' : ($payment->isRejected() ? 'badge-danger' : 'badge-warning') }}">
                                        {{ $payment->statusLabel() }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('customer.payments.show', $payment) }}" class="text-sm text-gold-dark hover:underline">Lihat Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-brown-light py-6">Belum ada pengajuan pembayaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Instruksi Transfer Bank --}}
    <div class="space-y-6">
        <div class="card-luxury space-y-4">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                Instruksi Pembayaran Transfer
            </h2>
            @if (! empty($bankTransfer['bank_name']) && ! empty($bankTransfer['account_number']))
                <div class="rounded-lg border border-champagne bg-white p-4 text-sm space-y-1.5">
                    <p><span class="text-brown-light">Bank:</span> <strong class="text-brown">{{ $bankTransfer['bank_name'] }}</strong></p>
                    <p><span class="text-brown-light">No. Rekening:</span> <strong class="text-brown">{{ $bankTransfer['account_number'] }}</strong></p>
                    <p><span class="text-brown-light">Atas Nama:</span> <strong class="text-brown">{{ $bankTransfer['account_holder'] }}</strong></p>
                </div>
            @else
                <div class="rounded-lg border border-champagne bg-ivory p-3 text-xs text-brown-light">
                    Informasi rekening transfer belum dikonfigurasi pada sistem. Hubungi administrator STARLA sebelum melakukan transfer.
                </div>
            @endif
            <p class="text-xs leading-relaxed text-brown-light">{{ $bankTransfer['instructions'] }}</p>

            @if ($invoice->isPayable())
                <a href="{{ route('customer.invoices.pay', $invoice) }}" class="btn-primary w-full">
                    Upload Bukti Pembayaran
                </a>
            @endif
        </div>
    </div>
</div>
@endsection

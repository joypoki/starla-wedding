@extends('layouts.app')

@section('title', 'Detail Pembayaran ' . $payment->payment_code)

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('customer.payments.index') }}" class="hover:underline">Riwayat Pembayaran</a> /
            <span class="text-brown font-medium">{{ $payment->payment_code }}</span>
        </nav>
        <h1 class="page-title">Pembayaran {{ $payment->payment_code }}</h1>
    </div>
    <a href="{{ route('customer.invoices.show', $payment->invoice) }}" class="btn-secondary shrink-0">Kembali ke Invoice</a>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 card space-y-4">
        <div class="flex items-center justify-between border-b border-champagne/40 pb-3">
            <div>
                <p class="text-xs text-brown-light">Nominal Pengajuan</p>
                <p class="font-display text-2xl font-bold text-gold-dark">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</p>
            </div>
            <span class="badge {{ $payment->isVerified() ? 'badge-success' : ($payment->isRejected() ? 'badge-danger' : 'badge-warning') }}">
                {{ $payment->statusLabel() }}
            </span>
        </div>

        @if ($payment->rejection_reason)
            <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <p class="font-semibold">Alasan Penolakan:</p>
                <p class="mt-1">{{ $payment->rejection_reason }}</p>
            </div>
        @endif

        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
            <div><dt class="text-brown-light">No. Invoice</dt><dd class="font-medium">{{ $payment->invoice?->invoice_number }}</dd></div>
            <div><dt class="text-brown-light">Metode</dt><dd class="font-medium">{{ $payment->methodLabel() }}</dd></div>
            <div><dt class="text-brown-light">Referensi</dt><dd class="font-medium">{{ $payment->reference_number ?: '—' }}</dd></div>
            <div><dt class="text-brown-light">Tanggal Transfer</dt><dd class="font-medium">{{ $payment->payment_date->translatedFormat('d F Y, H:i') }}</dd></div>
            @if ($payment->verified_at)
                <div><dt class="text-brown-light">Waktu Verifikasi</dt><dd class="font-medium">{{ $payment->verified_at->translatedFormat('d F Y, H:i') }}</dd></div>
            @endif
            @if ($payment->notes)
                <div class="sm:col-span-2"><dt class="text-brown-light">Catatan</dt><dd>{{ $payment->notes }}</dd></div>
            @endif
        </dl>
    </div>

    <div class="card space-y-3">
        <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">Bukti Transfer</h2>
        @if ($payment->proof_image)
            @if (str_ends_with(strtolower($payment->proof_image), '.pdf'))
                <a href="{{ route('payments.proof', $payment) }}" target="_blank" class="btn-primary w-full">Buka File Bukti (PDF)</a>
            @else
                <a href="{{ route('payments.proof', $payment) }}" target="_blank" class="block overflow-hidden rounded-lg border border-champagne/60">
                    <img src="{{ route('payments.proof', $payment) }}" alt="Bukti {{ $payment->payment_code }}" class="w-full object-cover max-h-80">
                </a>
                <a href="{{ route('payments.proof', $payment) }}" target="_blank" class="btn-secondary w-full text-xs">Lihat Ukuran Penuh</a>
            @endif
        @else
            <p class="text-sm text-brown-light">Tidak ada lampiran bukti.</p>
        @endif
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Verifikasi Pembayaran ' . $payment->payment_code)

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('payments.index') }}" class="hover:underline">Verifikasi Pembayaran</a> /
            <span class="text-brown font-medium">{{ $payment->payment_code }}</span>
        </nav>
        <h1 class="page-title">Detail Pembayaran {{ $payment->payment_code }}</h1>
        <p class="page-subtitle">Invoice {{ $payment->invoice?->invoice_number }} · Customer: {{ $payment->invoice?->booking?->customer?->user?->name }}</p>
    </div>
    <a href="{{ route('payments.index') }}" class="btn-secondary shrink-0">Kembali</a>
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
        <div class="card space-y-4">
            <div class="flex items-center justify-between border-b border-champagne/40 pb-3">
                <div>
                    <p class="text-xs text-brown-light">Nominal Diajukan</p>
                    <p class="font-display text-2xl font-bold text-gold-dark">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</p>
                </div>
                <span class="badge {{ $payment->isVerified() ? 'badge-success' : ($payment->isRejected() ? 'badge-danger' : 'badge-warning') }}">
                    {{ $payment->statusLabel() }}
                </span>
            </div>

            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                <div><dt class="text-brown-light">No. Invoice</dt><dd class="font-medium"><a href="{{ route('invoices.show', $payment->invoice) }}" class="text-gold-dark hover:underline">{{ $payment->invoice?->invoice_number }}</a></dd></div>
                <div><dt class="text-brown-light">Sisa Tagihan Saat Ini</dt><dd class="font-semibold text-brown">Rp {{ number_format((float) $payment->invoice?->remainingAmount(), 0, ',', '.') }}</dd></div>
                <div><dt class="text-brown-light">Metode Pembayaran</dt><dd class="font-medium">{{ $payment->methodLabel() }}</dd></div>
                <div><dt class="text-brown-light">Nomor Referensi</dt><dd class="font-medium">{{ $payment->reference_number ?: '—' }}</dd></div>
                <div><dt class="text-brown-light">Tanggal Transfer</dt><dd class="font-medium">{{ $payment->payment_date->translatedFormat('d F Y, H:i') }}</dd></div>
                <div><dt class="text-brown-light">Diajukan Oleh</dt><dd class="font-medium">{{ $payment->submitter?->name ?? $payment->invoice?->booking?->customer?->user?->name ?? '—' }}</dd></div>
                @if ($payment->verified_at)
                    <div><dt class="text-brown-light">Diproses Oleh</dt><dd class="font-medium">{{ $payment->verifier?->name ?? '—' }}</dd></div>
                    <div><dt class="text-brown-light">Waktu Verifikasi</dt><dd class="font-medium">{{ $payment->verified_at->translatedFormat('d F Y, H:i') }}</dd></div>
                @endif
                @if ($payment->notes)
                    <div class="sm:col-span-2"><dt class="text-brown-light">Catatan Customer</dt><dd>{{ $payment->notes }}</dd></div>
                @endif
                @if ($payment->rejection_reason)
                    <div class="sm:col-span-2 rounded-lg border border-red-200 bg-red-50 p-3 text-red-700">
                        <dt class="font-semibold">Alasan Penolakan</dt>
                        <dd>{{ $payment->rejection_reason }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        <div class="card space-y-3">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">Bukti Pembayaran</h2>
            @if ($payment->proof_image)
                @if (str_ends_with(strtolower($payment->proof_image), '.pdf'))
                    <a href="{{ route('payments.proof', $payment) }}" target="_blank" class="btn-primary">Buka Dokumen Bukti (PDF)</a>
                @else
                    <a href="{{ route('payments.proof', $payment) }}" target="_blank" class="block overflow-hidden rounded-lg border border-champagne/50 max-w-md">
                        <img src="{{ route('payments.proof', $payment) }}" alt="Bukti {{ $payment->payment_code }}" class="w-full object-contain max-h-96 bg-ivory">
                    </a>
                    <a href="{{ route('payments.proof', $payment) }}" target="_blank" class="btn-secondary text-xs">Buka Gambar Penuh</a>
                @endif
            @else
                <p class="text-sm text-brown-light">Tidak ada bukti diunggah.</p>
            @endif
        </div>
    </div>

    <div>
        @can('verify', $payment)
            <div class="card space-y-4" x-data="{ decision: '{{ old('decision', 'verify') }}' }">
                <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                    Keputusan Verifikasi
                </h2>

                <form method="POST"
                      action="{{ route('payments.verify', $payment) }}"
                      onsubmit="return confirm('Simpan keputusan verifikasi pembayaran {{ $payment->payment_code }}?');"
                      class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="decision" class="form-label">Keputusan</label>
                        <select id="decision" name="decision" x-model="decision" class="form-input" required>
                            <option value="verify">Setujui & Verifikasi Pembayaran</option>
                            <option value="reject">Tolak Pembayaran</option>
                        </select>
                    </div>

                    <div x-show="decision === 'reject'">
                        <label for="rejection_reason" class="form-label">Alasan Penolakan <span class="text-red-500">*</span></label>
                        <textarea id="rejection_reason"
                                  name="rejection_reason"
                                  rows="3"
                                  :required="decision === 'reject'"
                                  class="form-input"
                                  placeholder="Contoh: Mutasi dana belum masuk / bukti buram...">{{ old('rejection_reason') }}</textarea>
                    </div>

                    <button type="submit" class="btn-primary w-full">Simpan Keputusan</button>
                </form>
            </div>
        @endcan
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Detail Invoice ' . $invoice->invoice_number)

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('invoices.index') }}" class="hover:underline">Manajemen Invoice</a> /
            <span class="text-brown font-medium">{{ $invoice->invoice_number }}</span>
        </nav>
        <h1 class="page-title">Invoice {{ $invoice->invoice_number }}</h1>
        <p class="page-subtitle">Booking {{ $invoice->booking?->booking_code }} · Jatuh Tempo {{ $invoice->due_date?->translatedFormat('d F Y') }}</p>
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="btn-primary">Cetak Invoice</a>
        <a href="{{ route('invoices.index') }}" class="btn-secondary">Kembali</a>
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
                    <p class="text-xs text-brown-light">Customer</p>
                    <p class="font-display text-lg font-bold text-brown">{{ $invoice->booking?->customer?->user?->name ?? '—' }}</p>
                    <p class="text-xs text-brown-light">{{ $invoice->booking?->customer?->user?->email ?? '' }}</p>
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
                    <p class="text-xs text-brown-light">Terverifikasi</p>
                    <p class="font-display text-lg font-bold text-green-700">Rp {{ number_format((float) $invoice->verifiedPaidAmount(), 0, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-xs text-brown-light">Sisa Tagihan</p>
                    <p class="font-display text-lg font-bold text-gold-dark">Rp {{ number_format((float) $invoice->remainingAmount(), 0, ',', '.') }}</p>
                </div>
            </div>

            @if ($invoice->cancellation_reason)
                <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                    <p class="font-semibold">Alasan Pembatalan Invoice:</p>
                    <p>{{ $invoice->cancellation_reason }}</p>
                </div>
            @endif
        </div>

        <div class="card">
            <h2 class="font-display text-lg font-semibold text-brown mb-3">Histori Pembayaran</h2>
            <div class="overflow-x-auto">
                <table class="table-luxury w-full">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nominal</th>
                            <th>Metode</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoice->payments as $payment)
                            <tr>
                                <td class="font-semibold">{{ $payment->payment_code }}</td>
                                <td class="whitespace-nowrap">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                                <td>{{ $payment->methodLabel() }}</td>
                                <td>
                                    <span class="badge {{ $payment->isVerified() ? 'badge-success' : ($payment->isRejected() ? 'badge-danger' : 'badge-warning') }}">
                                        {{ $payment->statusLabel() }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('payments.show', $payment) }}" class="text-sm font-medium text-gold-dark hover:underline">
                                        {{ $payment->isPending() ? 'Verifikasi' : 'Detail' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-brown-light py-6">Belum ada pembayaran pada invoice ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        @can('cancel', $invoice)
            @if ($invoice->verifiedPaidCents() === 0)
                <div class="card space-y-4">
                    <h2 class="font-display text-lg font-semibold text-brown">Batalkan Invoice</h2>
                    <p class="text-xs text-brown-light">Invoice hanya dapat dibatalkan selama belum terdapat pembayaran terverifikasi.</p>
                    <form method="POST"
                          action="{{ route('invoices.cancel', $invoice) }}"
                          onsubmit="return confirm('Batalkan invoice {{ $invoice->invoice_number }}?');"
                          class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="cancellation_reason" class="form-label">Alasan Pembatalan <span class="text-red-500">*</span></label>
                            <textarea id="cancellation_reason" name="cancellation_reason" rows="2" class="form-input" required></textarea>
                        </div>
                        <button type="submit" class="btn-danger w-full">Batalkan Invoice</button>
                    </form>
                </div>
            @endif
        @endcan
    </div>
</div>
@endsection

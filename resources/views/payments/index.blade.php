@extends('layouts.app')

@section('title', 'Verifikasi & Riwayat Pembayaran')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <span>Dashboard</span> / <span class="text-brown font-medium">Verifikasi Pembayaran</span>
        </nav>
        <h1 class="page-title">Verifikasi & Riwayat Pembayaran</h1>
        <p class="page-subtitle">Periksa bukti transfer customer dan setujui atau tolak pengajuan pembayaran.</p>
    </div>
    <a href="{{ route('invoices.index') }}" class="btn-secondary shrink-0">Lihat Manajemen Invoice</a>
</div>

<div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5 mb-6">
    <div class="card p-4">
        <p class="text-xs text-brown-light">Menunggu Verifikasi</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $stats['pending_count'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Terverifikasi</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $stats['verified_count'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Ditolak</p>
        <p class="mt-1 font-display text-2xl font-bold text-red-700">{{ $stats['rejected_count'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Terverifikasi</p>
        <p class="mt-1 font-display text-base font-bold text-green-700">Rp {{ number_format((float) $stats['verified_total'], 0, ',', '.') }}</p>
    </div>
    <div class="card p-4 col-span-2 sm:col-span-1">
        <p class="text-xs text-brown-light">Nominal Pending</p>
        <p class="mt-1 font-display text-base font-bold text-amber-700">Rp {{ number_format((float) $stats['pending_total'], 0, ',', '.') }}</p>
    </div>
</div>

<div class="card mb-6">
    <form method="GET" action="{{ route('payments.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari kode pembayaran, invoice, customer..." class="form-input">
        <select name="status" class="form-input">
            <option value="">Semua Status</option>
            @foreach (\App\Models\Payment::statusLabels() as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary flex-1">Filter</button>
            <a href="{{ route('payments.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[920px]">
        <thead>
            <tr>
                <th>No. Pembayaran</th>
                <th>No. Invoice</th>
                <th>Customer</th>
                <th>Nominal</th>
                <th>Metode</th>
                <th>Tgl Pengajuan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($payments as $payment)
                <tr>
                    <td class="font-semibold text-brown whitespace-nowrap">{{ $payment->payment_code }}</td>
                    <td class="whitespace-nowrap">{{ $payment->invoice?->invoice_number }}</td>
                    <td>{{ $payment->invoice?->booking?->customer?->user?->name ?? '—' }}</td>
                    <td class="font-medium whitespace-nowrap">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                    <td>{{ $payment->methodLabel() }}</td>
                    <td class="whitespace-nowrap">{{ $payment->payment_date->translatedFormat('d M Y H:i') }}</td>
                    <td>
                        <span class="badge {{ $payment->isVerified() ? 'badge-success' : ($payment->isRejected() ? 'badge-danger' : 'badge-warning') }}">
                            {{ $payment->statusLabel() }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('payments.show', $payment) }}" class="text-sm font-medium text-gold-dark hover:underline">
                            {{ $payment->isPending() ? 'Proses Verifikasi' : 'Detail' }}
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="py-10 text-center text-brown-light">Belum ada transaksi pembayaran.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $payments->links() }}</div>
@endsection

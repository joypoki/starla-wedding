@extends('layouts.app')

@section('title', 'Invoice Saya')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="page-title">Invoice Saya</h1>
        <p class="page-subtitle">Pantau tagihan resmi, pembayaran terverifikasi, dan sisa pembayaran Anda.</p>
    </div>
    <a href="{{ route('customer.payments.index') }}" class="btn-secondary shrink-0">Riwayat Pembayaran</a>
</div>

{{-- Statistik Customer --}}
<div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6 mb-6">
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Invoice</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Belum Dibayar</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $stats['unpaid'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Sebagian Dibayar</p>
        <p class="mt-1 font-display text-2xl font-bold text-blue-700">{{ $stats['partial'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Lunas</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $stats['paid'] }}</p>
    </div>
    <div class="card p-4 col-span-2 sm:col-span-1">
        <p class="text-xs text-brown-light">Sudah Dibayar</p>
        <p class="mt-1 font-display text-base font-bold text-green-700">Rp {{ number_format((float) $stats['total_paid'], 0, ',', '.') }}</p>
    </div>
    <div class="card p-4 col-span-2 sm:col-span-1">
        <p class="text-xs text-brown-light">Sisa Tagihan</p>
        <p class="mt-1 font-display text-base font-bold text-gold-dark">Rp {{ number_format((float) $stats['total_remaining'], 0, ',', '.') }}</p>
    </div>
</div>

<div class="card mb-6">
    <form method="GET" action="{{ route('customer.invoices.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <select name="status" class="form-input sm:w-64">
            <option value="">Semua Status</option>
            @foreach (\App\Models\Invoice::statusLabels() as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('customer.invoices.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[780px]">
        <thead>
            <tr>
                <th>No. Invoice</th>
                <th>No. Booking</th>
                <th>Paket</th>
                <th>Jatuh Tempo</th>
                <th>Total Tagihan</th>
                <th>Sudah Dibayar</th>
                <th>Sisa Tagihan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($invoices as $invoice)
                <tr>
                    <td class="font-semibold text-brown whitespace-nowrap">{{ $invoice->invoice_number }}</td>
                    <td class="whitespace-nowrap">{{ $invoice->booking?->booking_code }}</td>
                    <td>{{ $invoice->booking?->package_name_snapshot }}</td>
                    <td class="whitespace-nowrap">{{ $invoice->due_date?->translatedFormat('d M Y') }}</td>
                    <td class="whitespace-nowrap">Rp {{ number_format((float) $invoice->total_amount, 0, ',', '.') }}</td>
                    <td class="whitespace-nowrap text-green-700">Rp {{ number_format((float) $invoice->verifiedPaidAmount(), 0, ',', '.') }}</td>
                    <td class="whitespace-nowrap font-semibold text-gold-dark">Rp {{ number_format((float) $invoice->remainingAmount(), 0, ',', '.') }}</td>
                    <td>
                        <span class="badge {{ $invoice->status === \App\Models\Invoice::STATUS_PAID ? 'badge-success' : ($invoice->status === \App\Models\Invoice::STATUS_CANCELLED ? 'badge-danger' : 'badge-warning') }}">
                            {{ $invoice->statusLabel() }}
                        </span>
                    </td>
                    <td>
                        <div class="flex items-center gap-3">
                            <a href="{{ route('customer.invoices.show', $invoice) }}" class="text-sm text-gold-dark hover:underline">Detail</a>
                            @if ($invoice->isPayable())
                                <a href="{{ route('customer.invoices.pay', $invoice) }}" class="text-sm font-medium text-brown hover:underline">Bayar</a>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="py-10 text-center text-brown-light">
                        Belum ada invoice. Invoice otomatis diterbitkan setelah pengajuan booking Anda disetujui Admin.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $invoices->links() }}</div>
@endsection

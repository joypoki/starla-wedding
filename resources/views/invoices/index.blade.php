@extends('layouts.app')

@section('title', 'Manajemen Invoice')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <span>Dashboard</span> / <span class="text-brown font-medium">Manajemen Invoice</span>
        </nav>
        <h1 class="page-title">Manajemen Invoice</h1>
        <p class="page-subtitle">Pantau seluruh tagihan, pembayaran terverifikasi, dan sisa saldo booking.</p>
    </div>
    <a href="{{ route('payments.index') }}" class="btn-primary shrink-0">Antrean Verifikasi Pembayaran</a>
</div>

{{-- Statistik Keuangan Terverifikasi --}}
<div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6 mb-6">
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Invoice</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $stats['total_invoices'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Invoice Lunas</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $stats['paid_count'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Belum Lunas</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $stats['unpaid_count'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Total Tagihan</p>
        <p class="mt-1 font-display text-base font-bold text-brown">Rp {{ number_format((float) $stats['total_billed'], 0, ',', '.') }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Terverifikasi</p>
        <p class="mt-1 font-display text-base font-bold text-green-700">Rp {{ number_format((float) $stats['total_verified'], 0, ',', '.') }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Sisa Tagihan</p>
        <p class="mt-1 font-display text-base font-bold text-gold-dark">Rp {{ number_format((float) $stats['total_remaining'], 0, ',', '.') }}</p>
    </div>
</div>

{{-- Filter --}}
<div class="card mb-6">
    <form method="GET" action="{{ route('invoices.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari no. invoice, booking, customer..." class="form-input lg:col-span-2">

        <select name="status" class="form-input">
            <option value="">Semua Status</option>
            @foreach (\App\Models\Invoice::statusLabels() as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
            @endforeach
        </select>

        <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-input" title="Dari Tanggal">
        <input type="date" name="date_to" value="{{ $dateTo }}" class="form-input" title="Sampai Tanggal">

        <div class="flex gap-2 sm:col-span-2 lg:col-span-5">
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('invoices.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[960px]">
        <thead>
            <tr>
                <th>No. Invoice</th>
                <th>No. Booking</th>
                <th>Customer</th>
                <th>Paket</th>
                <th>Tgl Invoice</th>
                <th>Total Tagihan</th>
                <th>Dibayar</th>
                <th>Sisa</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($invoices as $invoice)
                <tr>
                    <td class="font-semibold text-brown whitespace-nowrap">{{ $invoice->invoice_number }}</td>
                    <td class="whitespace-nowrap">{{ $invoice->booking?->booking_code }}</td>
                    <td>
                        <p class="font-medium">{{ $invoice->booking?->customer?->user?->name ?? '—' }}</p>
                        <p class="text-xs text-brown-light">{{ $invoice->booking?->customer?->user?->email ?? '' }}</p>
                    </td>
                    <td>{{ $invoice->booking?->package_name_snapshot }}</td>
                    <td class="whitespace-nowrap">{{ ($invoice->issued_at ?? $invoice->created_at)->translatedFormat('d M Y') }}</td>
                    <td class="whitespace-nowrap">Rp {{ number_format((float) $invoice->total_amount, 0, ',', '.') }}</td>
                    <td class="whitespace-nowrap text-green-700">Rp {{ number_format((float) $invoice->verifiedPaidAmount(), 0, ',', '.') }}</td>
                    <td class="whitespace-nowrap font-semibold text-gold-dark">Rp {{ number_format((float) $invoice->remainingAmount(), 0, ',', '.') }}</td>
                    <td>
                        <span class="badge {{ $invoice->status === \App\Models\Invoice::STATUS_PAID ? 'badge-success' : ($invoice->status === \App\Models\Invoice::STATUS_CANCELLED ? 'badge-danger' : 'badge-warning') }}">
                            {{ $invoice->statusLabel() }}
                        </span>
                    </td>
                    <td>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('invoices.show', $invoice) }}" class="text-sm text-gold-dark hover:underline">Detail</a>
                            <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="text-sm text-brown hover:underline">Cetak</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="py-10 text-center text-brown-light">Belum ada data invoice.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $invoices->links() }}</div>
@endsection

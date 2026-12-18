@extends('layouts.app')

@section('title', 'Laporan Invoice')

@section('content')
<div class="mb-6">
    <h1 class="page-title">Laporan Invoice</h1>
    <p class="page-subtitle">Daftar tagihan diterbitkan, pembayaran terverifikasi, sisa tagihan, dan pemisahan invoice yang dibatalkan.</p>
</div>

<x-reports.nav />

<x-period-filter-bar
    :action="route('reports.invoices')"
    :period="$period"
    :exportRoute="route('reports.export', array_merge(['type' => 'invoices'], request()->query()))"
    :printRoute="route('reports.print', array_merge(['type' => 'invoices'], request()->query()))">
    <div>
        <label class="form-label text-xs">Status Invoice</label>
        <select name="status" class="form-input text-sm">
            <option value="">Semua Status</option>
            @foreach (\App\Models\Invoice::statusLabels() as $st => $label)
                <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
</x-period-filter-bar>

<div class="grid grid-cols-2 gap-4 sm:grid-cols-5 mb-6">
    <div class="card p-4">
        <p class="text-xs text-brown-light">Invoice Aktif</p>
        <p class="mt-1 font-display text-2xl font-bold text-brown">{{ $summary['active_invoices_count'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Lunas</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">{{ $summary['paid_invoices_count'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Sebagian Dibayar</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">{{ $summary['partial_invoices_count'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Belum Dibayar</p>
        <p class="mt-1 font-display text-2xl font-bold text-red-700">{{ $summary['unpaid_invoices_count'] }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Dibatalkan (Terpisah)</p>
        <p class="mt-1 font-display text-2xl font-bold text-gray-600">{{ $summary['cancelled_invoices_count'] }}</p>
    </div>
</div>

<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[820px]">
        <thead>
            <tr>
                <th>No. Invoice</th>
                <th>Booking</th>
                <th>Customer</th>
                <th>Tgl Terbit</th>
                <th>Jatuh Tempo</th>
                <th>Total Tagihan</th>
                <th>Terbayar Verified</th>
                <th>Sisa Tagihan</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($invoices as $inv)
                <tr>
                    <td class="font-semibold"><a href="{{ route('invoices.show', $inv) }}" class="text-gold-dark hover:underline">{{ $inv->invoice_number }}</a></td>
                    <td class="text-xs">{{ $inv->booking?->booking_code ?? '—' }}</td>
                    <td>{{ $inv->booking?->customer?->user?->name ?? '—' }}</td>
                    <td class="text-xs whitespace-nowrap">{{ ($inv->issued_at ?? $inv->created_at)?->translatedFormat('d M Y') }}</td>
                    <td class="text-xs whitespace-nowrap">{{ $inv->due_date?->translatedFormat('d M Y') }}</td>
                    <td class="whitespace-nowrap">Rp {{ number_format((float) $inv->total_amount, 0, ',', '.') }}</td>
                    <td class="whitespace-nowrap text-green-700">Rp {{ number_format((float) $inv->verifiedPaidAmount(), 0, ',', '.') }}</td>
                    <td class="whitespace-nowrap font-semibold text-gold-dark">
                        {{ $inv->status === \App\Models\Invoice::STATUS_CANCELLED ? '—' : 'Rp ' . number_format((float) $inv->remainingAmount(), 0, ',', '.') }}
                    </td>
                    <td><span class="badge badge-gold">{{ $inv->statusLabel() }}</span></td>
                </tr>
            @empty
                <tr><td colspan="9" class="py-10 text-center text-brown-light">Belum ada data invoice pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($invoices->hasPages())
    <div class="mt-6">{{ $invoices->links() }}</div>
@endif
@endsection

@extends('layouts.app')

@section('title', 'Laporan Pembayaran')

@section('content')
<div class="mb-6">
    <h1 class="page-title">Laporan Transaksi Pembayaran</h1>
    <p class="page-subtitle">Rincian transaksi pembayaran verified, pending, dan ditolak beserta verifikatornya.</p>
</div>

<x-reports.nav />

<x-period-filter-bar
    :action="route('reports.payments')"
    :period="$period"
    :exportRoute="route('reports.export', array_merge(['type' => 'payments'], request()->query()))"
    :printRoute="route('reports.print', array_merge(['type' => 'payments'], request()->query()))">
    <div>
        <label class="form-label text-xs">Status Pembayaran</label>
        <select name="status" class="form-input text-sm">
            <option value="">Semua Status</option>
            <option value="verified" @selected(($filters['status'] ?? '') === 'verified')>Verified</option>
            <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Pending</option>
            <option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>Rejected</option>
        </select>
    </div>
</x-period-filter-bar>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-3 mb-6">
    <div class="card-luxury p-4">
        <p class="text-xs text-brown-light">Terverifikasi ({{ $summary['verified_payment_count'] }})</p>
        <p class="mt-1 font-display text-xl font-bold text-green-700">Rp {{ number_format((float) $summary['verified_revenue'], 0, ',', '.') }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Pending ({{ $summary['pending_payment_count'] }})</p>
        <p class="mt-1 font-display text-xl font-bold text-amber-700">Rp {{ number_format((float) $summary['pending_payment_total'], 0, ',', '.') }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Ditolak ({{ $summary['rejected_payment_count'] }})</p>
        <p class="mt-1 font-display text-xl font-bold text-red-700">Rp {{ number_format((float) $summary['rejected_payment_total'], 0, ',', '.') }}</p>
    </div>
</div>

<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[820px]">
        <thead>
            <tr>
                <th>Kode Pembayaran</th>
                <th>No. Invoice</th>
                <th>Customer</th>
                <th>Tanggal Bayar</th>
                <th>Metode</th>
                <th>Nominal</th>
                <th>Status</th>
                <th>Verifikator & Waktu</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($payments as $p)
                <tr>
                    <td class="font-semibold"><a href="{{ route('payments.show', $p) }}" class="text-gold-dark hover:underline">{{ $p->payment_code }}</a></td>
                    <td class="text-xs">{{ $p->invoice?->invoice_number ?? '—' }}</td>
                    <td>{{ $p->invoice?->booking?->customer?->user?->name ?? '—' }}</td>
                    <td class="text-xs whitespace-nowrap">{{ $p->payment_date?->translatedFormat('d M Y') }}</td>
                    <td class="text-xs">{{ ucfirst(str_replace('_', ' ', (string) $p->payment_method)) }}</td>
                    <td class="whitespace-nowrap font-semibold">Rp {{ number_format((float) $p->amount, 0, ',', '.') }}</td>
                    <td><span class="badge badge-gold">{{ ucfirst($p->status) }}</span></td>
                    <td class="text-xs">
                        @if ($p->verifier)
                            {{ $p->verifier->name }} ({{ $p->verified_at?->translatedFormat('d M Y H:i') }})
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-10 text-center text-brown-light">Belum ada transaksi pembayaran pada filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($payments->hasPages())
    <div class="mt-6">{{ $payments->links() }}</div>
@endif
@endsection

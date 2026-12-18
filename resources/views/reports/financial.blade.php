@extends('layouts.app')

@section('title', 'Laporan Pendapatan & Keuangan')

@section('content')
<div class="mb-6">
    <h1 class="page-title">Laporan Pendapatan & Keuangan</h1>
    <p class="page-subtitle">Perhitungan presisi integer sen berbasis pembayaran berstatus verified dan pemisahan invoice aktif/dibatalkan.</p>
</div>

<x-reports.nav />

<x-period-filter-bar
    :action="route('reports.financial')"
    :period="$period"
    :exportRoute="route('reports.export', array_merge(['type' => 'financial'], request()->query()))"
    :printRoute="route('reports.print', array_merge(['type' => 'financial'], request()->query()))" />

@if (! empty($summary['reconciliation_exceptions']))
    <div class="mb-6 rounded-xl border border-red-300 bg-red-50 p-4 text-xs text-red-800">
        <p class="font-semibold mb-1">Pengecualian Rekonsiliasi Terdeteksi (Perlu Pemeriksaan):</p>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach ($summary['reconciliation_exceptions'] as $ex)
                <li>{{ $ex }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
    <div class="card-luxury p-5">
        <p class="text-xs text-brown-light">Pendapatan Diterima (Verified)</p>
        <p class="mt-1 font-display text-2xl font-bold text-green-700">Rp {{ number_format((float) $summary['verified_revenue'], 0, ',', '.') }}</p>
        <p class="text-[11px] text-brown-light mt-1">{{ $summary['verified_payment_count'] }} transaksi terverifikasi</p>
        @if ($series['previous_amount'] !== null)
            <p class="text-[11px] mt-1 font-medium {{ ($series['comparison_percent'] ?? 0) >= 0 ? 'text-green-700' : 'text-red-700' }}">
                Periode sebelumnya: Rp {{ number_format((float) $series['previous_amount'], 0, ',', '.') }}
                @if ($series['comparison_percent'] !== null)
                    ({{ $series['comparison_percent'] >= 0 ? '+' : '' }}{{ $series['comparison_percent'] }}%)
                @endif
            </p>
        @endif
    </div>

    <div class="card p-5">
        <p class="text-xs text-brown-light">Pembayaran Pending (Bukan Pendapatan)</p>
        <p class="mt-1 font-display text-2xl font-bold text-amber-700">Rp {{ number_format((float) $summary['pending_payment_total'], 0, ',', '.') }}</p>
        <p class="text-[11px] text-brown-light mt-1">{{ $summary['pending_payment_count'] }} pengajuan menunggu verifikasi</p>
    </div>

    <div class="card p-5">
        <p class="text-xs text-brown-light">Pembayaran Ditolak</p>
        <p class="mt-1 font-display text-2xl font-bold text-red-700">Rp {{ number_format((float) $summary['rejected_payment_total'], 0, ',', '.') }}</p>
        <p class="text-[11px] text-brown-light mt-1">{{ $summary['rejected_payment_count'] }} transaksi ditolak</p>
    </div>

    <div class="card-luxury p-5">
        <p class="text-xs text-brown-light">Total Sisa Tagihan Aktif</p>
        <p class="mt-1 font-display text-2xl font-bold text-gold-dark">Rp {{ number_format((float) $summary['remaining_balance'], 0, ',', '.') }}</p>
        <p class="text-[11px] text-brown-light mt-1">Dari total tagihan Rp {{ number_format((float) $summary['total_billed'], 0, ',', '.') }}</p>
    </div>
</div>

{{-- Invoice Receivables Breakdown --}}
<div class="grid grid-cols-2 gap-4 sm:grid-cols-4 mb-8">
    <div class="card p-4">
        <p class="text-xs text-brown-light">Invoice Lunas ({{ $summary['paid_invoices_count'] }})</p>
        <p class="mt-1 font-display text-base font-bold text-green-700">Rp {{ number_format((float) $summary['paid_invoices_amount'], 0, ',', '.') }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Sebagian Dibayar ({{ $summary['partial_invoices_count'] }})</p>
        <p class="mt-1 font-display text-base font-bold text-amber-700">Rp {{ number_format((float) $summary['partial_invoices_amount'], 0, ',', '.') }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs text-brown-light">Belum Dibayar ({{ $summary['unpaid_invoices_count'] }})</p>
        <p class="mt-1 font-display text-base font-bold text-red-700">Rp {{ number_format((float) $summary['unpaid_invoices_amount'], 0, ',', '.') }}</p>
    </div>
    <div class="card p-4 bg-gray-50">
        <p class="text-xs text-brown-light">Dibatalkan / Terpisah ({{ $summary['cancelled_invoices_count'] }})</p>
        <p class="mt-1 font-display text-base font-bold text-gray-600">Rp {{ number_format((float) $summary['cancelled_invoices_amount'], 0, ',', '.') }}</p>
    </div>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-2 mb-8">
    <x-charts.line-chart title="Tren Pendapatan Harian (Verified)" :subtitle="'Berdasarkan tanggal verifikasi | ' . $period['label']" :items="$series['daily']" :isCurrency="true" />
    <x-charts.bar-chart title="Pendapatan Bulanan & Tahunan" :subtitle="'Periode: ' . $period['label']" :items="$series['monthly']" :isCurrency="true" />
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3 mb-8">
    <div class="card">
        <h3 class="font-display text-base font-semibold text-brown mb-3">Ringkasan Pendapatan Tahunan</h3>
        @if (empty($series['yearly']))
            <p class="text-xs text-brown-light">Belum ada pendapatan terverifikasi pada periode ini.</p>
        @else
            <ul class="space-y-2 text-sm">
                @foreach ($series['yearly'] as $yr)
                    <li class="flex justify-between border-b border-champagne/30 pb-2 last:border-none">
                        <span class="font-medium text-brown">Tahun {{ $yr['label'] }}</span>
                        <span class="font-bold text-green-700">Rp {{ number_format((float) $yr['amount'], 0, ',', '.') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="lg:col-span-2 card overflow-x-auto p-0">
        <div class="p-4 border-b border-champagne/40 flex items-center justify-between">
            <h3 class="font-display text-base font-semibold text-brown">Transaksi Pembayaran Terverifikasi (Dasar Pendapatan)</h3>
            <a href="{{ route('reports.payments', ['status' => 'verified']) }}" class="text-xs text-gold-dark hover:underline">Lihat Buku Pembayaran</a>
        </div>
        <table class="table-luxury w-full min-w-[640px]">
            <thead>
                <tr><th>Kode</th><th>Invoice</th><th>Customer</th><th>Nominal Verified</th><th>Tgl Verifikasi</th></tr>
            </thead>
            <tbody>
                @forelse ($recentVerifiedPayments as $pay)
                    <tr>
                        <td class="font-semibold"><a href="{{ route('payments.show', $pay) }}" class="text-gold-dark hover:underline">{{ $pay->payment_code }}</a></td>
                        <td>{{ $pay->invoice?->invoice_number ?? '—' }}</td>
                        <td>{{ $pay->invoice?->booking?->customer?->user?->name ?? '—' }}</td>
                        <td class="font-semibold text-green-700 whitespace-nowrap">Rp {{ number_format((float) $pay->amount, 0, ',', '.') }}</td>
                        <td class="text-xs whitespace-nowrap">{{ ($pay->verified_at ?? $pay->payment_date)?->translatedFormat('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-brown-light">Belum ada transaksi terverifikasi pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($recentVerifiedPayments->hasPages())
    <div class="mt-4">{{ $recentVerifiedPayments->links() }}</div>
@endif
@endsection

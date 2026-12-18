@extends('layouts.app')

@section('title', 'Riwayat Pembayaran Saya')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="page-title">Riwayat Pembayaran</h1>
        <p class="page-subtitle">Daftar seluruh pengajuan pembayaran dan status verifikasinya.</p>
    </div>
    <a href="{{ route('customer.invoices.index') }}" class="btn-secondary shrink-0">Lihat Invoice Saya</a>
</div>

<div class="card mb-6">
    <form method="GET" action="{{ route('customer.payments.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <select name="status" class="form-input sm:w-64">
            <option value="">Semua Status</option>
            @foreach (\App\Models\Payment::statusLabels() as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('customer.payments.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[720px]">
        <thead>
            <tr>
                <th>Kode Pembayaran</th>
                <th>No. Invoice</th>
                <th>Metode</th>
                <th>Nominal</th>
                <th>Tanggal Transfer</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($payments as $payment)
                <tr>
                    <td class="font-semibold text-brown">{{ $payment->payment_code }}</td>
                    <td>{{ $payment->invoice?->invoice_number }}</td>
                    <td>{{ $payment->methodLabel() }}</td>
                    <td class="font-medium whitespace-nowrap">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                    <td class="whitespace-nowrap">{{ $payment->payment_date->translatedFormat('d M Y H:i') }}</td>
                    <td>
                        <span class="badge {{ $payment->isVerified() ? 'badge-success' : ($payment->isRejected() ? 'badge-danger' : 'badge-warning') }}">
                            {{ $payment->statusLabel() }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('customer.payments.show', $payment) }}" class="text-sm text-gold-dark hover:underline">Detail</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="py-10 text-center text-brown-light">Belum ada riwayat pembayaran.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $payments->links() }}</div>
@endsection

@extends('layouts.app')

@section('title', 'Ajukan Pembayaran — ' . $invoice->invoice_number)

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <nav class="text-xs text-brown-light mb-1">
            <a href="{{ route('customer.invoices.index') }}" class="hover:underline">Invoice Saya</a> /
            <a href="{{ route('customer.invoices.show', $invoice) }}" class="hover:underline">{{ $invoice->invoice_number }}</a> /
            <span class="text-brown font-medium">Upload Pembayaran</span>
        </nav>
        <h1 class="page-title">Ajukan Pembayaran Manual</h1>
        <p class="page-subtitle">Invoice {{ $invoice->invoice_number }} · Sisa tersedia untuk dibayar: Rp {{ number_format((float) $invoice->availableToSubmitAmount(), 0, ',', '.') }}</p>
    </div>
    <a href="{{ route('customer.invoices.show', $invoice) }}" class="btn-secondary shrink-0">Kembali</a>
</div>

@if ($errors->any())
    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <form method="POST" action="{{ route('customer.invoices.pay.store', $invoice) }}" enctype="multipart/form-data" class="card space-y-5">
            @csrf

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="amount" class="form-label">Nominal Pembayaran (Rp) <span class="text-red-500">*</span></label>
                    <input id="amount"
                           name="amount"
                           type="number"
                           step="0.01"
                           min="1"
                           max="{{ $invoice->availableToSubmitAmount() }}"
                           value="{{ old('amount', $invoice->availableToSubmitAmount()) }}"
                           class="form-input"
                           required>
                    <p class="mt-1 text-xs text-brown-light">
                        Anda dapat membayar sebagian (DP/cicilan) atau penuh hingga Rp {{ number_format((float) $invoice->availableToSubmitAmount(), 0, ',', '.') }}.
                    </p>
                </div>

                <div>
                    <label for="payment_method" class="form-label">Metode Pembayaran <span class="text-red-500">*</span></label>
                    <select id="payment_method" name="payment_method" class="form-input" required>
                        @foreach ($paymentMethods as $key => $label)
                            <option value="{{ $key }}" @selected(old('payment_method') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="payment_date" class="form-label">Tanggal & Waktu Transfer <span class="text-red-500">*</span></label>
                    <input id="payment_date"
                           name="payment_date"
                           type="datetime-local"
                           value="{{ old('payment_date', now()->format('Y-m-d\TH:i')) }}"
                           class="form-input"
                           required>
                </div>

                <div>
                    <label for="reference_number" class="form-label">Nomor Referensi / Nama Pengirim</label>
                    <input id="reference_number"
                           name="reference_number"
                           type="text"
                           value="{{ old('reference_number') }}"
                           placeholder="Contoh: TRF-998812 / a.n. Budi"
                           class="form-input">
                </div>
            </div>

            <div>
                <label for="proof_image" class="form-label">Bukti Transfer <span class="text-red-500">*</span></label>
                <input id="proof_image"
                       name="proof_image"
                       type="file"
                       accept="image/jpeg,image/png,image/webp,application/pdf"
                       class="block w-full text-sm text-brown file:mr-3 file:rounded-lg file:border-0 file:bg-champagne/30 file:px-3 file:py-2 file:text-xs file:font-medium file:text-brown hover:file:bg-champagne/50"
                       required>
                <p class="mt-1 text-xs text-brown-light">Format JPG, JPEG, PNG, WEBP, atau PDF. Maksimal 4 MB.</p>
            </div>

            <div>
                <label for="notes" class="form-label">Catatan Tambahan</label>
                <textarea id="notes" name="notes" rows="2" class="form-input" placeholder="Misal: Pembayaran termin 1 (DP)...">{{ old('notes') }}</textarea>
            </div>

            <div class="flex flex-wrap gap-3 pt-2">
                <button type="submit" class="btn-primary">Kirim Bukti Pembayaran</button>
                <a href="{{ route('customer.invoices.show', $invoice) }}" class="btn-secondary">Batal</a>
            </div>
        </form>
    </div>

    <div class="card-luxury space-y-3 h-fit">
        <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">Ringkasan Tagihan</h2>
        <div class="text-sm space-y-2">
            <div class="flex justify-between">
                <span class="text-brown-light">Total Invoice</span>
                <span class="font-medium">Rp {{ number_format((float) $invoice->total_amount, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-brown-light">Sudah Terverifikasi</span>
                <span class="text-green-700">Rp {{ number_format((float) $invoice->verifiedPaidAmount(), 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-brown-light">Menunggu Verifikasi</span>
                <span class="text-amber-700">Rp {{ number_format((float) $invoice->pendingAmount(), 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between border-t border-champagne/40 pt-2 font-bold">
                <span>Maks. Pengajuan Saat Ini</span>
                <span class="text-gold-dark">Rp {{ number_format((float) $invoice->availableToSubmitAmount(), 0, ',', '.') }}</span>
            </div>
        </div>
    </div>
</div>
@endsection

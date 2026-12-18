<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Invoice {{ $invoice->invoice_number }} — STARLA Wedding Organizer</title>
    <style>
        @page { size: A4; margin: 16mm; }
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; color: #3B302A; background: #F8F5F0; margin: 0; padding: 24px; }
        .sheet { max-width: 794px; margin: 0 auto; background: #FFFFFF; border: 1px solid #C8A96B; padding: 36px; border-radius: 10px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #C8A96B; padding-bottom: 18px; margin-bottom: 24px; }
        .brand { font-family: 'Playfair Display', Georgia, serif; font-size: 28px; font-weight: 700; color: #3B302A; margin: 0; }
        .subbrand { font-size: 11px; letter-spacing: 2px; text-transform: uppercase; color: #A07828; margin-top: 2px; }
        .meta { text-align: right; font-size: 13px; }
        .meta h2 { margin: 0 0 6px; font-size: 18px; color: #3B302A; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px; font-size: 13px; }
        .box { background: #FAF9F6; border: 1px solid #EAE2D7; border-radius: 8px; padding: 14px; }
        .box h3 { margin: 0 0 8px; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #6B4C2A; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; font-size: 13px; }
        th { background: #F8F5F0; text-align: left; padding: 10px 12px; border-bottom: 1px solid #C8A96B; font-size: 12px; text-transform: uppercase; color: #6B4C2A; }
        td { padding: 10px 12px; border-bottom: 1px solid #EAE2D7; }
        .totals { width: 320px; margin-left: auto; font-size: 13px; }
        .totals td { border: none; padding: 5px 0; }
        .totals .grand { border-top: 2px solid #C8A96B; font-weight: 700; font-size: 15px; padding-top: 8px; color: #A07828; }
        .bank { background: #FAF9F6; border: 1px dashed #C8A96B; border-radius: 8px; padding: 14px; font-size: 12px; margin-top: 20px; }
        .actions { max-width: 794px; margin: 0 auto 16px; display: flex; justify-content: flex-end; gap: 10px; }
        .btn { padding: 8px 18px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; border: 1px solid #C8A96B; }
        .btn-gold { background: #C9A84C; color: #FFFFFF; border-color: #C9A84C; }
        .btn-outline { background: #FFFFFF; color: #3B302A; }
        @media print {
            body { background: #FFFFFF; padding: 0; }
            .sheet { border: none; padding: 0; border-radius: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="actions no-print">
        <button type="button" onclick="window.print()" class="btn btn-gold">Cetak / Simpan PDF</button>
        <button type="button" onclick="window.close()" class="btn btn-outline">Tutup</button>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <h1 class="brand">STARLA</h1>
                <div class="subbrand">Wedding Organizer</div>
            </div>
            <div class="meta">
                <h2>INVOICE</h2>
                <div><strong>Nomor:</strong> {{ $invoice->invoice_number }}</div>
                <div><strong>Tanggal Terbit:</strong> {{ ($invoice->issued_at ?? $invoice->created_at)->translatedFormat('d F Y') }}</div>
                <div><strong>Jatuh Tempo:</strong> {{ $invoice->due_date?->translatedFormat('d F Y') }}</div>
                <div><strong>Status:</strong> {{ $invoice->statusLabel() }}</div>
            </div>
        </div>

        <div class="grid">
            <div class="box">
                <h3>Ditagihkan Kepada</h3>
                <div><strong>{{ $invoice->booking?->customer?->user?->name ?? '—' }}</strong></div>
                <div>{{ $invoice->booking?->customer?->user?->email ?? '' }}</div>
                @if ($invoice->booking?->customer?->user?->phone)
                    <div>Telp: {{ $invoice->booking->customer->user->phone }}</div>
                @endif
            </div>

            <div class="box">
                <h3>Referensi Booking & Acara</h3>
                <div><strong>Kode Booking:</strong> {{ $invoice->booking?->booking_code }}</div>
                <div><strong>Paket:</strong> {{ $invoice->booking?->package_name_snapshot }}</div>
                <div><strong>Tanggal Acara:</strong> {{ $invoice->booking?->event_date?->translatedFormat('d F Y') }}</div>
                <div><strong>Lokasi:</strong> {{ $invoice->booking?->event_location }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Deskripsi Item / Layanan</th>
                    <th>Qty</th>
                    <th style="text-align: right;">Nilai</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>Paket {{ $invoice->booking?->package_name_snapshot }}</strong>
                        @if ($invoice->booking?->partner_name)
                            <div style="font-size: 12px; color: #6B4C2A;">Pasangan: {{ $invoice->booking->partner_name }}</div>
                        @endif
                    </td>
                    <td>1</td>
                    <td style="text-align: right;">Rp {{ number_format((float) $invoice->total_amount, 0, ',', '.') }}</td>
                </tr>
                @foreach ($invoice->booking?->bookingItems ?? [] as $item)
                    <tr>
                        <td style="padding-left: 24px; color: #6B4C2A;">• {{ $item->item_name }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td style="text-align: right; color: #6B4C2A;">Termasuk dalam paket</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr>
                <td>Total Tagihan</td>
                <td style="text-align: right;">Rp {{ number_format((float) $invoice->total_amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Pembayaran Terverifikasi</td>
                <td style="text-align: right;">Rp {{ number_format((float) $invoice->verifiedPaidAmount(), 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="grand">Sisa Tagihan</td>
                <td class="grand" style="text-align: right;">Rp {{ number_format((float) $invoice->remainingAmount(), 0, ',', '.') }}</td>
            </tr>
        </table>

        <div class="bank">
            <strong>Informasi Pembayaran Transfer Manual</strong>
            @if (! empty($bankTransfer['bank_name']) && ! empty($bankTransfer['account_number']))
                <div style="margin-top: 6px;">
                    Bank: <strong>{{ $bankTransfer['bank_name'] }}</strong> ·
                    No. Rekening: <strong>{{ $bankTransfer['account_number'] }}</strong> ·
                    a.n. <strong>{{ $bankTransfer['account_holder'] }}</strong>
                </div>
            @else
                <div style="margin-top: 6px;">Hubungi administrator STARLA untuk informasi rekening tujuan transfer resmi.</div>
            @endif
            <div style="margin-top: 4px; color: #6B4C2A;">{{ $bankTransfer['instructions'] }}</div>
        </div>
    </div>
</body>
</html>

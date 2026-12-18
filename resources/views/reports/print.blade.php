<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — STARLA Wedding Organizer</title>
    <style>
        body { font-family: 'Inter', Arial, sans-serif; color: #3B302A; margin: 24px; background: #fff; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #C8A96B; padding-bottom: 12px; margin-bottom: 16px; }
        .brand { font-family: Georgia, serif; font-size: 22px; font-weight: bold; color: #3B302A; }
        .meta { font-size: 12px; color: #6B4C2A; margin-top: 4px; }
        .summary { background: #F8F5F0; border: 1px solid #C8A96B; border-radius: 6px; padding: 10px 14px; font-size: 12px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th, td { border: 1px solid #EAE2D7; padding: 6px 8px; text-align: left; }
        th { background: #F8F5F0; font-weight: 600; }
        .actions { margin-bottom: 16px; }
        .btn { background: #C9A84C; color: #fff; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 12px; }
        @media print {
            .actions { display: none; }
            body { margin: 10px; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button onclick="window.print()" class="btn">Cetak Dokumen (Print / Save as PDF)</button>
    </div>

    <div class="header">
        <div>
            <div class="brand">STARLA Wedding Organizer</div>
            <div style="font-size: 16px; font-weight: 600; margin-top: 4px;">{{ $title }}</div>
            <div class="meta">Periode: {{ $period['label'] ?? 'Semua Periode' }} ({{ $period['timezone'] ?? 'Asia/Jakarta' }})</div>
        </div>
        <div class="meta" style="text-align: right;">
            Dicetak oleh: {{ auth()->user()->name }}<br>
            Waktu cetak: {{ now()->translatedFormat('d M Y H:i') }}
        </div>
    </div>

    @if (! empty($summaryNote))
        <div class="summary">{{ $summaryNote }}</div>
    @endif

    <table>
        <thead>
            <tr>
                @foreach ($headers as $head)
                    <th>{{ $head }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) }}" style="text-align: center; padding: 16px; color: #6B4C2A;">
                        Tidak ada data pada filter yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

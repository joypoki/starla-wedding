<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rundown {{ $rundown->title }} — {{ $event->event_name }}</title>
    <style>
        @page { size: A4; margin: 15mm; }
        body { font-family: 'Inter', system-ui, sans-serif; color: #3B302A; background: #F8F5F0; margin: 0; padding: 24px; }
        .sheet { max-width: 794px; margin: 0 auto; background: #FFF; border: 1px solid #C8A96B; border-radius: 10px; padding: 32px; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #C8A96B; padding-bottom: 14px; margin-bottom: 20px; }
        .brand { font-family: 'Playfair Display', Georgia, serif; font-size: 24px; font-weight: 700; margin: 0; }
        .meta { font-size: 12px; color: #6B4C2A; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 16px; }
        th { background: #F8F5F0; text-align: left; padding: 10px; border-bottom: 1px solid #C8A96B; font-size: 11px; text-transform: uppercase; }
        td { padding: 10px; border-bottom: 1px solid #EAE2D7; vertical-align: top; }
        .actions { max-width: 794px; margin: 0 auto 12px; text-align: right; }
        .btn { background: #C9A84C; color: #FFF; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; cursor: pointer; }
        @media print {
            body { background: #FFF; padding: 0; }
            .sheet { border: none; padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="actions no-print">
        <button type="button" onclick="window.print()" class="btn">Cetak Rundown</button>
    </div>

    <div class="sheet">
        <div class="head">
            <div>
                <h1 class="brand">STARLA — Rundown Acara</h1>
                <div style="font-size: 16px; font-weight: 600; margin-top: 4px;">{{ $rundown->title }}</div>
            </div>
            <div class="meta" style="text-align: right;">
                <div><strong>Event:</strong> {{ $event->event_name }}</div>
                <div><strong>Tanggal:</strong> {{ $event->start_date?->translatedFormat('d F Y') }}</div>
                <div><strong>Lokasi:</strong> {{ $event->venue ?: '—' }}</div>
            </div>
        </div>

        @if ($rundown->description)
            <p style="font-size: 13px; color: #6B4C2A;">{{ $rundown->description }}</p>
        @endif

        <table>
            <thead>
                <tr>
                    <th style="width: 40px;">No</th>
                    <th style="width: 115px;">Waktu</th>
                    <th>Kegiatan</th>
                    <th>Lokasi</th>
                    <th>PIC</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rundown->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td style="white-space: nowrap; font-weight: 600;">
                            {{ substr((string) $item->start_time, 0, 5) }}
                            @if ($item->end_time) – {{ substr((string) $item->end_time, 0, 5) }} @endif
                        </td>
                        <td style="font-weight: 600;">{{ $item->activity }}</td>
                        <td>{{ $item->location ?: '—' }}</td>
                        <td>{{ $item->person_in_charge ?: '—' }}</td>
                        <td>{{ $item->notes ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align: center; color: #6B4C2A;">Belum ada agenda pada rundown ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>

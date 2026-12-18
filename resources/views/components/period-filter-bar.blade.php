@props([
    'action',
    'period',
    'exportRoute' => null,
    'printRoute'  => null,
])

<div class="card mb-6" x-data="{ periodKey: '{{ $period['key'] ?? 'all' }}' }">
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="GET" action="{{ $action }}" class="space-y-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="form-label text-xs">Periode Waktu ({{ $period['timezone'] ?? 'Asia/Jakarta' }})</label>
                <select name="period" x-model="periodKey" class="form-input text-sm">
                    @foreach (($period['presets'] ?? \App\Services\PeriodFilterService::PRESETS) as $k => $label)
                        <option value="{{ $k }}" @selected(($period['key'] ?? 'all') === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div x-show="periodKey === 'custom'" x-cloak>
                <label class="form-label text-xs">Tanggal Mulai</label>
                <input type="date" name="start_date" value="{{ $period['start_date'] ?? '' }}" class="form-input text-sm">
            </div>

            <div x-show="periodKey === 'custom'" x-cloak>
                <label class="form-label text-xs">Tanggal Akhir</label>
                <input type="date" name="end_date" value="{{ $period['end_date'] ?? '' }}" class="form-input text-sm">
            </div>

            {{ $slot }}
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-champagne/40">
            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="btn-primary !px-4 !py-2 text-xs">Terapkan Filter</button>
                <a href="{{ $action }}" class="btn-secondary !px-4 !py-2 text-xs">Reset</a>
                <span class="text-xs text-brown-light ml-1">
                    Periode aktif: <strong class="text-brown">{{ $period['label'] ?? 'Semua Periode' }}</strong>
                </span>
            </div>

            @if ($exportRoute || $printRoute)
                <div class="flex flex-wrap items-center gap-2">
                    @if ($exportRoute)
                        <a href="{{ $exportRoute }}" class="btn-secondary !px-3.5 !py-2 text-xs">
                            Export CSV
                        </a>
                    @endif
                    @if ($printRoute)
                        <a href="{{ $printRoute }}" target="_blank" rel="noopener noreferrer" class="btn-secondary !px-3.5 !py-2 text-xs">
                            Cetak Laporan
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </form>
</div>

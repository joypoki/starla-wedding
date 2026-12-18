@props([
    'title',
    'subtitle'   => null,
    'items'      => [],
    'isCurrency' => false,
])

@php
    $points = collect($items)->values();
    $count  = $points->count();
    $maxVal = max(1, (float) $points->max('value'));
    $svgW   = 520;
    $svgH   = 180;
    $padX   = 32;
    $padY   = 20;
    $usableW = $svgW - ($padX * 2);
    $usableH = $svgH - ($padY * 2);

    $coords = [];
    if ($count > 0) {
        foreach ($points as $idx => $pt) {
            $x = $count === 1
                ? $svgW / 2
                : $padX + (($idx / ($count - 1)) * $usableW);
            $val = (float) ($pt['value'] ?? 0);
            $y = $padY + $usableH - (($val / $maxVal) * $usableH);
            $coords[] = [
                'x'     => round($x, 1),
                'y'     => round($y, 1),
                'label' => $pt['label'],
                'value' => $val,
            ];
        }
    }

    $polylinePoints = collect($coords)->map(fn ($c) => "{$c['x']},{$c['y']}")->implode(' ');
    $areaPoints = $count > 0
        ? ($coords[0]['x'] . ',' . ($padY + $usableH) . ' ' . $polylinePoints . ' ' . $coords[$count - 1]['x'] . ',' . ($padY + $usableH))
        : '';
@endphp

<div class="card h-full flex flex-col justify-between">
    <div>
        <div class="mb-4">
            <h3 class="font-display text-base font-semibold text-brown">{{ $title }}</h3>
            @if ($subtitle)
                <p class="text-xs text-brown-light mt-0.5">{{ $subtitle }}</p>
            @endif
        </div>

        @if ($count === 0)
            <div class="rounded-lg border border-dashed border-champagne bg-ivory/60 py-10 text-center text-xs text-brown-light">
                Belum ada data tren untuk periode yang dipilih.
            </div>
        @else
            <div class="w-full overflow-hidden">
                <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" class="w-full h-44">
                    {{-- Horizontal grid lines --}}
                    <line x1="{{ $padX }}" y1="{{ $padY }}" x2="{{ $svgW - $padX }}" y2="{{ $padY }}" stroke="#EAE2D7" stroke-dasharray="4" />
                    <line x1="{{ $padX }}" y1="{{ $padY + ($usableH / 2) }}" x2="{{ $svgW - $padX }}" y2="{{ $padY + ($usableH / 2) }}" stroke="#EAE2D7" stroke-dasharray="4" />
                    <line x1="{{ $padX }}" y1="{{ $padY + $usableH }}" x2="{{ $svgW - $padX }}" y2="{{ $padY + $usableH }}" stroke="#C8A96B" />

                    @if ($count > 1)
                        <polygon points="{{ $areaPoints }}" fill="#C9A84C" fill-opacity="0.14" />
                        <polyline fill="none" stroke="#A07828" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" points="{{ $polylinePoints }}" />
                    @endif

                    @foreach ($coords as $pt)
                        <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="4.5" fill="#C9A84C" stroke="#FAF9F6" stroke-width="1.5">
                            <title>{{ $pt['label'] }}: {{ $isCurrency ? 'Rp ' . number_format($pt['value'], 0, ',', '.') : number_format($pt['value'], 0, ',', '.') }}</title>
                        </circle>
                    @endforeach
                </svg>
            </div>

            <div class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                @foreach ($points->take(6) as $pt)
                    <div class="rounded-lg bg-ivory/80 px-2.5 py-1.5 border border-champagne/40">
                        <p class="text-[11px] text-brown-light truncate">{{ $pt['label'] }}</p>
                        <p class="font-semibold text-brown">
                            {{ $isCurrency ? 'Rp ' . number_format((float) $pt['value'], 0, ',', '.') : number_format((float) $pt['value'], 0, ',', '.') }}
                        </p>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

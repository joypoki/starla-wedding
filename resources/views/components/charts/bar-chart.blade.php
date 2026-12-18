@props([
    'title',
    'subtitle' => null,
    'items'    => [],
    'unit'     => '',
    'prefix'   => '',
    'isCurrency' => false,
])

@php
    $collection = collect($items);
    $maxVal = max(1, (float) $collection->max('value'));
@endphp

<div class="card h-full flex flex-col justify-between">
    <div>
        <div class="mb-4">
            <h3 class="font-display text-base font-semibold text-brown">{{ $title }}</h3>
            @if ($subtitle)
                <p class="text-xs text-brown-light mt-0.5">{{ $subtitle }}</p>
            @endif
        </div>

        @if ($collection->isEmpty() || $collection->sum('value') <= 0 && ! $collection->contains(fn ($i) => ($i['value'] ?? 0) > 0))
            <div class="rounded-lg border border-dashed border-champagne bg-ivory/60 py-10 text-center text-xs text-brown-light">
                Belum ada data pada periode yang dipilih.
            </div>
        @else
            <div class="space-y-3">
                @foreach ($collection as $item)
                    @php
                        $val = (float) ($item['value'] ?? 0);
                        $pct = $maxVal > 0 ? min(100, round(($val / $maxVal) * 100, 1)) : 0;
                        $formatted = $isCurrency
                            ? 'Rp ' . number_format($val, 0, ',', '.')
                            : $prefix . number_format($val, 0, ',', '.') . ($unit ? ' ' . $unit : '');
                    @endphp
                    <div>
                        <div class="flex items-center justify-between gap-2 text-xs mb-1">
                            <span class="font-medium text-brown truncate">{{ $item['label'] }}</span>
                            <span class="font-semibold text-gold-dark shrink-0">
                                {{ $formatted }}
                                @if (! empty($item['meta']))
                                    <span class="text-brown-light font-normal">({{ $item['meta'] }})</span>
                                @endif
                            </span>
                        </div>
                        <div class="h-2.5 w-full rounded-full bg-champagne/30 overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-300"
                                 style="width: {{ $pct }}%; background-color: {{ $item['color'] ?? '#C9A84C' }};"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

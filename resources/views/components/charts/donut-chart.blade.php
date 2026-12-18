@props([
    'title',
    'subtitle' => null,
    'items'    => [],
])

@php
    $collection = collect($items);
    $total = $collection->sum('value');
    $radius = 44;
    $circumference = 2 * pi() * $radius;
    $offset = 0;
@endphp

<div class="card h-full flex flex-col justify-between">
    <div>
        <div class="mb-4">
            <h3 class="font-display text-base font-semibold text-brown">{{ $title }}</h3>
            @if ($subtitle)
                <p class="text-xs text-brown-light mt-0.5">{{ $subtitle }}</p>
            @endif
        </div>

        @if ($total <= 0)
            <div class="rounded-lg border border-dashed border-champagne bg-ivory/60 py-10 text-center text-xs text-brown-light">
                Belum ada distribusi data pada periode ini.
            </div>
        @else
            <div class="flex flex-col sm:flex-row items-center gap-6">
                <div class="relative shrink-0 h-32 w-32">
                    <svg viewBox="0 0 120 120" class="h-32 w-32 -rotate-90">
                        <circle cx="60" cy="60" r="{{ $radius }}" fill="transparent" stroke="#F8F5F0" stroke-width="16" />
                        @foreach ($collection as $item)
                            @php
                                $val = (float) ($item['value'] ?? 0);
                                $len = ($val / $total) * $circumference;
                                $dashArray = "{$len} {$circumference}";
                                $dashOffset = -$offset;
                                $offset += $len;
                            @endphp
                            @if ($val > 0)
                                <circle cx="60" cy="60" r="{{ $radius }}"
                                        fill="transparent"
                                        stroke="{{ $item['color'] ?? '#C9A84C' }}"
                                        stroke-width="16"
                                        stroke-dasharray="{{ $dashArray }}"
                                        stroke-dashoffset="{{ $dashOffset }}" />
                            @endif
                        @endforeach
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="font-display text-xl font-bold text-brown">{{ number_format($total, 0, ',', '.') }}</span>
                        <span class="text-[10px] uppercase tracking-wider text-brown-light">Total</span>
                    </div>
                </div>

                <div class="flex-1 w-full space-y-2 text-xs">
                    @foreach ($collection as $item)
                        @php
                            $val = (float) ($item['value'] ?? 0);
                            $pct = $total > 0 ? round(($val / $total) * 100, 1) : 0;
                        @endphp
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="h-2.5 w-2.5 rounded-full shrink-0" style="background-color: {{ $item['color'] ?? '#C9A84C' }};"></span>
                                <span class="text-brown truncate">{{ $item['label'] }}</span>
                            </div>
                            <span class="font-semibold text-brown shrink-0">
                                {{ number_format($val, 0, ',', '.') }} <span class="text-brown-light font-normal">({{ $pct }}%)</span>
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>

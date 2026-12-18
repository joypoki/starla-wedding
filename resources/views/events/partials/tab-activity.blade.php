<div class="card space-y-4">
    <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
        Riwayat Aktivitas Operasional Event
    </h2>

    <ul class="space-y-3 text-sm">
        @forelse ($event->activityLogs as $log)
            <li class="border-l-2 border-gold pl-3 py-1">
                <p class="text-brown">{{ $log->description }}</p>
                <p class="text-xs text-brown-light mt-0.5">
                    Oleh: {{ $log->actor?->name ?? 'Sistem' }} · {{ $log->created_at->translatedFormat('d M Y, H:i') }}
                </p>
            </li>
        @empty
            <li class="text-brown-light">Belum ada aktivitas operasional tercatat.</li>
        @endforelse
    </ul>
</div>

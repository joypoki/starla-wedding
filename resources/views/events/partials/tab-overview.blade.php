<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 card space-y-5">
        <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
            Ringkasan Operasional Event
        </h2>

        @can('update', $event)
            <form method="POST" action="{{ route('events.update', $event) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="event_name" class="form-label">Nama Event</label>
                    <input id="event_name" name="event_name" type="text" value="{{ old('event_name', $event->event_name) }}" class="form-input" required>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="bride_name" class="form-label">Nama Mempelai Wanita</label>
                        <input id="bride_name" name="bride_name" type="text" value="{{ old('bride_name', $event->bride_name) }}" class="form-input">
                    </div>
                    <div>
                        <label for="groom_name" class="form-label">Nama Mempelai Pria</label>
                        <input id="groom_name" name="groom_name" type="text" value="{{ old('groom_name', $event->groom_name) }}" class="form-input">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="start_date" class="form-label">Tanggal Mulai</label>
                        <input id="start_date" name="start_date" type="date" value="{{ old('start_date', $event->start_date?->format('Y-m-d')) }}" class="form-input" required>
                    </div>
                    <div>
                        <label for="end_date" class="form-label">Tanggal Selesai</label>
                        <input id="end_date" name="end_date" type="date" value="{{ old('end_date', $event->end_date?->format('Y-m-d')) }}" class="form-input">
                    </div>
                </div>

                <div>
                    <label for="venue" class="form-label">Lokasi / Venue</label>
                    <textarea id="venue" name="venue" rows="2" class="form-input">{{ old('venue', $event->venue) }}</textarea>
                </div>

                <div>
                    <label for="description" class="form-label">Catatan Operasional Event</label>
                    <textarea id="description" name="description" rows="3" class="form-input">{{ old('description', $event->description) }}</textarea>
                </div>

                <button type="submit" class="btn-primary">Simpan Perubahan Event</button>
            </form>
        @else
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                <div><dt class="text-brown-light">Nama Event</dt><dd class="font-semibold">{{ $event->event_name }}</dd></div>
                <div><dt class="text-brown-light">Paket Booking</dt><dd class="font-medium">{{ $event->booking?->package_name_snapshot }}</dd></div>
                <div><dt class="text-brown-light">Tanggal Mulai</dt><dd class="font-medium">{{ $event->start_date?->translatedFormat('d F Y') }}</dd></div>
                <div><dt class="text-brown-light">Jam & Tamu</dt><dd class="font-medium">{{ $event->booking?->event_time?->format('H:i') ?? '—' }} · {{ $event->booking?->guest_count ?? '—' }} tamu</dd></div>
                <div class="sm:col-span-2"><dt class="text-brown-light">Lokasi</dt><dd class="font-medium">{{ $event->venue ?: '—' }}</dd></div>
                @if ($event->description)
                    <div class="sm:col-span-2"><dt class="text-brown-light">Catatan Operasional</dt><dd>{{ $event->description }}</dd></div>
                @endif
            </dl>
        @endcan
    </div>

    <div class="space-y-6">
        <div class="card-luxury space-y-3 text-sm">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">Referensi Booking</h2>
            <div><span class="text-brown-light">Kode Booking:</span> <strong>{{ $event->booking?->booking_code }}</strong></div>
            <div><span class="text-brown-light">Paket:</span> {{ $event->booking?->package_name_snapshot }}</div>
            <div><span class="text-brown-light">Jumlah Tamu:</span> {{ $event->booking?->guest_count ?? '—' }} orang</div>
            @if (Auth::user()->isSuperAdmin() || Auth::user()->isAdmin())
                <div><span class="text-brown-light">Customer:</span> {{ $event->booking?->customer?->user?->name ?? '—' }}</div>
                <a href="{{ route('bookings.show', $event->booking) }}" class="text-xs text-gold-dark hover:underline block pt-1">Lihat Detail Booking →</a>
            @endif
        </div>

        @can('updateStatus', $event)
            <div class="card space-y-4">
                <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">Status Operasional</h2>
                <form method="POST" action="{{ route('events.update-status', $event) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="form-input" required>
                        @foreach ($event->allowedTransitions() as $nextStatus)
                            <option value="{{ $nextStatus }}">{{ \App\Models\Event::statusLabels()[$nextStatus] ?? $nextStatus }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn-primary w-full">Ubah Status Event</button>
                </form>
            </div>
        @endcan
    </div>
</div>

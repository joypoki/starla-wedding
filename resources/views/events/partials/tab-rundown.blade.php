<div class="space-y-6">
    @can('manageOperations', $event)
        <div class="card">
            <h2 class="font-display text-lg font-semibold text-brown mb-3">Buat Rundown Baru</h2>
            <form method="POST" action="{{ route('events.rundowns.store', $event) }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                @csrf
                <input type="text" name="title" placeholder="Judul rundown (misal: Rundown Resepsi Utama)" class="form-input sm:col-span-2" required>
                <select name="status" class="form-input">
                    <option value="{{ \App\Models\Rundown::STATUS_DRAFT }}">Draft (Internal)</option>
                    <option value="{{ \App\Models\Rundown::STATUS_APPROVED }}">Dipublikasikan (Tampil Customer)</option>
                </select>
                <button type="submit" class="btn-primary">Buat Rundown</button>
            </form>
        </div>
    @endcan

    @forelse ($event->rundowns as $rundown)
        <div class="card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-champagne/40 pb-3">
                <div>
                    <h3 class="font-display text-lg font-bold text-brown">{{ $rundown->title }}</h3>
                    <span class="badge {{ $rundown->isPublished() ? 'badge-success' : 'badge-warning' }}">
                        {{ \App\Models\Rundown::statusLabels()[$rundown->status] ?? $rundown->status }}
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @can('manageOperations', $event)
                        <form method="POST" action="{{ route('events.rundowns.update', [$event, $rundown]) }}" class="flex items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="title" value="{{ $rundown->title }}">
                            <select name="status" class="form-input py-1 text-xs">
                                <option value="{{ \App\Models\Rundown::STATUS_DRAFT }}" @selected($rundown->status === \App\Models\Rundown::STATUS_DRAFT)>Draft (Internal)</option>
                                <option value="{{ \App\Models\Rundown::STATUS_APPROVED }}" @selected($rundown->status === \App\Models\Rundown::STATUS_APPROVED)>Dipublikasikan</option>
                            </select>
                            <button type="submit" class="btn-secondary py-1.5 px-3 text-xs">Update Status</button>
                        </form>
                    @endcan
                    <a href="{{ route('events.rundowns.print', [$event, $rundown]) }}" target="_blank" class="btn-primary py-1.5 px-3 text-xs">
                        Cetak Rundown
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="table-luxury w-full">
                    <thead>
                        <tr>
                            <th>Urutan</th>
                            <th>Waktu</th>
                            <th>Kegiatan</th>
                            <th>Lokasi</th>
                            <th>PIC</th>
                            <th>Catatan</th>
                            @can('manageOperations', $event)
                                <th>Aksi</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rundown->items as $item)
                            <tr>
                                <td>{{ $item->sort_order }}</td>
                                <td class="whitespace-nowrap font-semibold">
                                    {{ substr((string) $item->start_time, 0, 5) }}
                                    @if ($item->end_time) – {{ substr((string) $item->end_time, 0, 5) }} @endif
                                </td>
                                <td class="font-medium">{{ $item->activity }}</td>
                                <td>{{ $item->location ?: '—' }}</td>
                                <td>{{ $item->person_in_charge ?: '—' }}</td>
                                <td class="text-xs text-brown-light">{{ $item->notes ?: '—' }}</td>
                                @can('manageOperations', $event)
                                    <td>
                                        <form method="POST" action="{{ route('events.rundowns.items.destroy', [$event, $rundown, $item]) }}" onsubmit="return confirm('Hapus agenda ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-red-600 hover:underline">Hapus</button>
                                        </form>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-brown-light py-4">Belum ada item kegiatan rundown.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @can('manageOperations', $event)
                <form method="POST" action="{{ route('events.rundowns.items.store', [$event, $rundown]) }}" class="grid grid-cols-1 gap-2 sm:grid-cols-6 pt-3 border-t border-champagne/40">
                    @csrf
                    <input type="text" name="activity" placeholder="Nama kegiatan..." class="form-input text-xs sm:col-span-2" required>
                    <input type="time" name="start_time" class="form-input text-xs" required>
                    <input type="time" name="end_time" class="form-input text-xs">
                    <input type="text" name="location" placeholder="Lokasi" class="form-input text-xs">
                    <input type="text" name="person_in_charge" placeholder="PIC" class="form-input text-xs">
                    <input type="number" name="sort_order" min="1" placeholder="Urutan" class="form-input text-xs">
                    <input type="text" name="notes" placeholder="Catatan teknis..." class="form-input text-xs sm:col-span-4">
                    <button type="submit" class="btn-secondary text-xs">+ Tambah Kegiatan</button>
                </form>
            @endcan
        </div>
    @empty
        <div class="card text-center py-8 text-sm text-brown-light">Belum ada rundown untuk event ini.</div>
    @endforelse
</div>

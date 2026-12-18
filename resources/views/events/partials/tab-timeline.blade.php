<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 card space-y-4">
        <h2 class="font-display text-lg font-semibold text-brown">Timeline Persiapan (Kronologis)</h2>

        <div class="space-y-4">
            @forelse ($event->timelines as $tl)
                <div class="rounded-xl border {{ $tl->isOverdue() ? 'border-red-300 bg-red-50/40' : 'border-champagne/60 bg-ivory/40' }} p-4 space-y-2">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold text-brown">
                                {{ $tl->title }}
                                @if ($tl->isOverdue())
                                    <span class="badge badge-danger ml-1">Terlambat</span>
                                @endif
                                <span class="badge {{ $tl->is_customer_visible ? 'badge-info' : 'bg-gray-100 text-gray-700' }} ml-1">
                                    {{ $tl->is_customer_visible ? 'Publik Customer' : 'Internal' }}
                                </span>
                            </p>
                            <p class="text-xs text-gold-dark font-medium mt-0.5">
                                {{ $tl->start_at?->translatedFormat('d M Y, H:i') }}
                                @if ($tl->end_at) – {{ $tl->end_at->translatedFormat('d M Y, H:i') }} @endif
                            </p>
                            @if ($tl->description)
                                <p class="text-xs text-brown-light mt-1">{{ $tl->description }}</p>
                            @endif
                            <p class="text-xs text-brown-light mt-1">PIC: {{ $tl->assignee?->name ?? '—' }}</p>
                        </div>

                        <span class="badge {{ $tl->status === \App\Models\Timeline::STATUS_COMPLETED ? 'badge-success' : 'badge-warning' }}">
                            {{ \App\Models\Timeline::statusLabels()[$tl->status] ?? $tl->status }}
                        </span>
                    </div>

                    @can('manageOperations', $event)
                        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-champagne/30">
                            <form method="POST" action="{{ route('events.timelines.update', [$event, $tl]) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="title" value="{{ $tl->title }}">
                                <input type="hidden" name="start_at" value="{{ $tl->start_at?->format('Y-m-d\TH:i') }}">
                                <input type="hidden" name="is_customer_visible" value="{{ $tl->is_customer_visible ? '1' : '0' }}">
                                <select name="status" class="form-input py-1 text-xs w-36">
                                    @foreach (\App\Models\Timeline::statusLabels() as $tk => $tlbl)
                                        <option value="{{ $tk }}" @selected($tl->status === $tk)>{{ $tlbl }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn-primary py-1.5 px-3 text-xs">Simpan</button>
                            </form>

                            <form method="POST" action="{{ route('events.timelines.destroy', [$event, $tl]) }}" onsubmit="return confirm('Hapus aktivitas timeline ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-red-600 hover:underline">Hapus</button>
                            </form>
                        </div>
                    @endcan
                </div>
            @empty
                <p class="text-sm text-brown-light py-6 text-center">Belum ada jadwal timeline persiapan.</p>
            @endforelse
        </div>
    </div>

    @can('manageOperations', $event)
        <div class="card space-y-4 h-fit">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">Tambah Aktivitas Timeline</h2>
            <form method="POST" action="{{ route('events.timelines.store', $event) }}" class="space-y-3">
                @csrf
                <div>
                    <label for="tl_title" class="form-label">Judul Aktivitas</label>
                    <input id="tl_title" name="title" type="text" placeholder="Contoh: Technical Meeting Vendor" class="form-input" required>
                </div>
                <div>
                    <label for="tl_start" class="form-label">Mulai</label>
                    <input id="tl_start" name="start_at" type="datetime-local" class="form-input" required>
                </div>
                <div>
                    <label for="tl_end" class="form-label">Selesai (Opsional)</label>
                    <input id="tl_end" name="end_at" type="datetime-local" class="form-input">
                </div>
                <div>
                    <label for="tl_assignee" class="form-label">Penanggung Jawab</label>
                    <select id="tl_assignee" name="assigned_to" class="form-input">
                        <option value="">-- Pilih PIC --</option>
                        @foreach ($event->staff as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tl_desc" class="form-label">Keterangan</label>
                    <textarea id="tl_desc" name="description" rows="2" class="form-input"></textarea>
                </div>
                <input type="hidden" name="status" value="scheduled">
                <label class="flex items-center gap-2 text-xs text-brown cursor-pointer">
                    <input type="hidden" name="is_customer_visible" value="0">
                    <input type="checkbox" name="is_customer_visible" value="1" class="rounded border-champagne text-gold">
                    <span>Tampilkan kepada Customer</span>
                </label>
                <button type="submit" class="btn-primary w-full">Tambah Timeline</button>
            </form>
        </div>
    @endcan
</div>

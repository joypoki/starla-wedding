<div class="space-y-6">
    @can('manageOperations', $event)
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-brown-light">Progres event dihitung otomatis dari persentase checklist berstatus Selesai.</p>
            <form method="POST" action="{{ route('events.checklists.apply-templates', $event) }}">
                @csrf
                <button type="submit" class="btn-secondary text-xs">Terapkan Template Checklist Aktif</button>
            </form>
        </div>
    @endcan

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 card space-y-4">
            <h2 class="font-display text-lg font-semibold text-brown">Daftar Checklist Persiapan</h2>

            @forelse ($event->checklistItems as $item)
                <div class="rounded-xl border border-champagne/60 bg-ivory/40 p-4 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-brown">{{ $item->title }}</span>
                                @if ($item->category)
                                    <span class="badge badge-gold">{{ $item->category }}</span>
                                @endif
                                <span class="badge {{ $item->is_customer_visible ? 'badge-info' : 'bg-gray-100 text-gray-700' }}">
                                    {{ $item->is_customer_visible ? 'Terlihat Customer' : 'Internal' }}
                                </span>
                            </div>
                            @if ($item->description)
                                <p class="text-xs text-brown-light mt-1">{{ $item->description }}</p>
                            @endif
                            <p class="text-xs text-brown-light mt-1">
                                Target: {{ $item->due_date?->translatedFormat('d M Y') ?? '—' }} ·
                                Prioritas: {{ \App\Models\ChecklistItem::priorities()[$item->priority] ?? $item->priority }} ·
                                PIC: {{ $item->assignee?->name ?? 'Belum ditentukan' }}
                            </p>
                        </div>

                        <span class="badge {{ $item->status === \App\Models\ChecklistItem::STATUS_COMPLETED ? 'badge-success' : ($item->status === \App\Models\ChecklistItem::STATUS_BLOCKED ? 'badge-danger' : 'badge-warning') }}">
                            {{ $item->statusLabel() }}
                        </span>
                    </div>

                    @can('manageOperations', $event)
                        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-champagne/30">
                            <form method="POST" action="{{ route('events.checklists.update', [$event, $item]) }}" class="flex flex-wrap items-center gap-2 flex-1">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="title" value="{{ $item->title }}">
                                <input type="hidden" name="priority" value="{{ $item->priority }}">
                                <input type="hidden" name="category" value="{{ $item->category }}">
                                <input type="hidden" name="is_customer_visible" value="{{ $item->is_customer_visible ? '1' : '0' }}">
                                <select name="status" class="form-input py-1 text-xs w-40">
                                    @foreach (\App\Models\ChecklistItem::statusLabels() as $k => $lbl)
                                        <option value="{{ $k }}" @selected($item->status === $k)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="notes" value="{{ $item->notes }}" placeholder="Catatan progres..." class="form-input py-1 text-xs flex-1 min-w-[140px]">
                                <button type="submit" class="btn-primary py-1.5 px-3 text-xs">Update</button>
                            </form>

                            <form method="POST" action="{{ route('events.checklists.destroy', [$event, $item]) }}" onsubmit="return confirm('Hapus checklist ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-red-600 hover:underline px-2">Hapus</button>
                            </form>
                        </div>
                    @endcan
                </div>
            @empty
                <p class="text-sm text-brown-light py-6 text-center">Belum ada item checklist untuk event ini.</p>
            @endforelse
        </div>

        @can('manageOperations', $event)
            <div class="card space-y-4 h-fit">
                <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">Tambah Pekerjaan Checklist</h2>
                <form method="POST" action="{{ route('events.checklists.store', $event) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="cl_category" class="form-label">Kategori</label>
                        <select id="cl_category" name="category" class="form-input">
                            @foreach (\App\Models\ChecklistItem::categories() as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="cl_title" class="form-label">Judul Pekerjaan</label>
                        <input id="cl_title" name="title" type="text" class="form-input" required>
                    </div>
                    <div>
                        <label for="cl_desc" class="form-label">Deskripsi</label>
                        <textarea id="cl_desc" name="description" rows="2" class="form-input"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="cl_due" class="form-label">Target Tanggal</label>
                            <input id="cl_due" name="due_date" type="date" class="form-input">
                        </div>
                        <div>
                            <label for="cl_priority" class="form-label">Prioritas</label>
                            <select id="cl_priority" name="priority" class="form-input">
                                @foreach (\App\Models\ChecklistItem::priorities() as $pk => $pl)
                                    <option value="{{ $pk }}" @selected($pk === 'medium')>{{ $pl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="cl_assignee" class="form-label">Penanggung Jawab</label>
                        <select id="cl_assignee" name="assigned_to" class="form-input">
                            <option value="">-- Belum Ditentukan --</option>
                            @foreach ($event->staff as $st)
                                <option value="{{ $st->id }}">{{ $st->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <input type="hidden" name="status" value="pending">
                    <label class="flex items-center gap-2 text-xs text-brown cursor-pointer">
                        <input type="hidden" name="is_customer_visible" value="0">
                        <input type="checkbox" name="is_customer_visible" value="1" class="rounded border-champagne text-gold">
                        <span>Tampilkan kepada Customer di Wedding Journey</span>
                    </label>
                    <button type="submit" class="btn-primary w-full">Tambah Checklist</button>
                </form>
            </div>
        @endcan
    </div>
</div>

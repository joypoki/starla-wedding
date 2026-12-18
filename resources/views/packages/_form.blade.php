@php
    $isEdit = isset($package) && $package->exists;
    $attachedServices = $isEdit
        ? $package->services->keyBy('id')
        : collect();
    $oldServices = collect(old('services', []))->keyBy('service_id');
@endphp

@if ($errors->any())
    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        <p class="font-semibold mb-1">Periksa kembali data yang dimasukkan:</p>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    {{-- Informasi Paket --}}
    <div class="lg:col-span-2 space-y-5">
        <div class="card space-y-4">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                Informasi Utama Paket
            </h2>

            <div>
                <label for="name" class="form-label">Nama Paket <span class="text-red-500">*</span></label>
                <input id="name"
                       name="name"
                       type="text"
                       value="{{ old('name', $isEdit ? $package->name : '') }}"
                       class="form-input"
                       placeholder="Contoh: Royal Heritage Wedding"
                       required>
            </div>

            <div>
                <label for="slug" class="form-label">Slug URL (opsional, otomatis dari nama jika kosong)</label>
                <input id="slug"
                       name="slug"
                       type="text"
                       value="{{ old('slug', $isEdit ? $package->slug : '') }}"
                       class="form-input"
                       placeholder="royal-heritage-wedding">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="price" class="form-label">Harga Paket (Rp) <span class="text-red-500">*</span></label>
                    <input id="price"
                           name="price"
                           type="number"
                           step="0.01"
                           min="0"
                           value="{{ old('price', $isEdit ? $package->price : '') }}"
                           class="form-input"
                           placeholder="75000000"
                           required>
                </div>

                <div>
                    <label for="guest_capacity" class="form-label">Kapasitas Tamu (orang)</label>
                    <input id="guest_capacity"
                           name="guest_capacity"
                           type="number"
                           min="1"
                           value="{{ old('guest_capacity', $isEdit ? $package->guest_capacity : '') }}"
                           class="form-input"
                           placeholder="Contoh: 500">
                </div>
            </div>

            <div>
                <label for="status" class="form-label">Status Paket <span class="text-red-500">*</span></label>
                <select id="status" name="status" class="form-input" required>
                    @php $currentStatus = old('status', $isEdit ? $package->status : \App\Models\Package::STATUS_DRAFT); @endphp
                    <option value="{{ \App\Models\Package::STATUS_DRAFT }}" @selected($currentStatus === \App\Models\Package::STATUS_DRAFT)>Draft</option>
                    <option value="{{ \App\Models\Package::STATUS_ACTIVE }}" @selected($currentStatus === \App\Models\Package::STATUS_ACTIVE)>Aktif (Tampil di Katalog)</option>
                    <option value="{{ \App\Models\Package::STATUS_INACTIVE }}" @selected($currentStatus === \App\Models\Package::STATUS_INACTIVE)>Nonaktif</option>
                </select>
            </div>

            <div>
                <label for="description" class="form-label">Deskripsi Paket</label>
                <textarea id="description"
                          name="description"
                          rows="4"
                          class="form-input"
                          placeholder="Jelaskan detail konsep, fasilitas, dan keunggulan paket wedding...">{{ old('description', $isEdit ? $package->description : '') }}</textarea>
            </div>
        </div>

        {{-- Layanan dalam Paket --}}
        <div class="card space-y-4">
            <div class="border-b border-champagne/40 pb-2">
                <h2 class="font-display text-lg font-semibold text-brown">Layanan yang Termasuk</h2>
                <p class="text-xs text-brown-light mt-0.5">Centang layanan yang termasuk dalam paket beserta jumlah dan catatan khusus.</p>
            </div>

            @if ($services->isEmpty())
                <div class="rounded-lg border border-champagne bg-ivory p-4 text-sm text-brown-light">
                    Belum ada data layanan. <a href="{{ route('services.create') }}" class="font-medium text-gold-dark underline">Tambah layanan terlebih dahulu</a>.
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($services as $index => $service)
                        @php
                            $oldEntry    = $oldServices->get($service->id);
                            $pivotModel  = $attachedServices->get($service->id);
                            $isChecked   = $oldServices->isNotEmpty()
                                ? $oldEntry !== null
                                : $pivotModel !== null;
                            $qtyValue    = $oldEntry['quantity'] ?? ($pivotModel?->pivot?->quantity ?? 1);
                            $notesValue  = $oldEntry['notes'] ?? ($pivotModel?->pivot?->notes ?? '');
                        @endphp
                        <div class="rounded-lg border border-champagne/60 bg-ivory/40 p-3">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <label class="flex items-start gap-2.5 cursor-pointer">
                                    <input type="checkbox"
                                           name="services[{{ $index }}][service_id]"
                                           value="{{ $service->id }}"
                                           @checked($isChecked)
                                           class="mt-1 h-4 w-4 rounded border-champagne text-gold focus:ring-gold">
                                    <div>
                                        <span class="font-medium text-sm text-brown">{{ $service->name }}</span>
                                        @if (! $service->is_active)
                                            <span class="badge badge-warning ml-1">Nonaktif</span>
                                        @endif
                                        <p class="text-xs text-brown-light">
                                            Harga referensi: Rp {{ number_format((float) $service->price, 0, ',', '.') }}
                                        </p>
                                    </div>
                                </label>

                                <div class="flex items-center gap-2 sm:w-40">
                                    <label class="text-xs text-brown-light whitespace-nowrap">Jumlah:</label>
                                    <input type="number"
                                           name="services[{{ $index }}][quantity]"
                                           value="{{ $qtyValue }}"
                                           min="1"
                                           class="form-input py-1.5 px-2.5 text-sm">
                                </div>
                            </div>
                            <div class="mt-2">
                                <input type="text"
                                       name="services[{{ $index }}][notes]"
                                       value="{{ $notesValue }}"
                                       placeholder="Catatan layanan untuk paket ini (opsional)"
                                       class="form-input py-1.5 text-xs">
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Foto Paket & Aksi --}}
    <div class="space-y-5">
        <div class="card space-y-4">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">
                Foto Paket
            </h2>

            @if ($isEdit && $package->image_url)
                <div class="overflow-hidden rounded-lg border border-champagne/60 bg-ivory">
                    <img src="{{ $package->image_url }}" alt="{{ $package->name }}" class="h-48 w-full object-cover">
                </div>
                <label class="flex items-center gap-2 text-sm text-red-700 cursor-pointer">
                    <input type="checkbox" name="remove_image" value="1" class="rounded border-red-300 text-red-600">
                    <span>Hapus foto saat ini</span>
                </label>
            @endif

            <div>
                <label for="image" class="form-label">{{ $isEdit ? 'Ganti Foto Paket' : 'Upload Foto Paket' }}</label>
                <input id="image"
                       name="image"
                       type="file"
                       accept="image/jpeg,image/png,image/webp"
                       class="block w-full text-sm text-brown file:mr-3 file:rounded-lg file:border-0 file:bg-champagne/30 file:px-3 file:py-2 file:text-xs file:font-medium file:text-brown hover:file:bg-champagne/50">
                <p class="mt-1 text-xs text-brown-light">Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</p>
            </div>
        </div>

        <div class="card flex flex-col gap-3">
            <button type="submit" class="btn-primary w-full">
                {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Paket' }}
            </button>
            <a href="{{ route('packages.index') }}" class="btn-secondary w-full">Batal</a>
        </div>
    </div>
</div>

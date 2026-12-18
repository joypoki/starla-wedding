@if ($errors->any())
    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        <p class="font-semibold mb-1">Terdapat kesalahan pada data portofolio:</p>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 card space-y-4">
        <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">Detail Konten Portofolio</h2>

        <div>
            <label for="title" class="form-label">Judul Portofolio <span class="text-red-500">*</span></label>
            <input id="title" type="text" name="title" value="{{ old('title', $portfolio->title ?? '') }}" placeholder="Contoh: Royal Ballroom Reception Jakarta" class="form-input" required>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="slug" class="form-label">Slug URL (otomatis jika kosong)</label>
                <input id="slug" type="text" name="slug" value="{{ old('slug', $portfolio->slug ?? '') }}" placeholder="royal-ballroom-reception-jakarta" class="form-input">
            </div>

            <div>
                <label for="vendor_id" class="form-label">Vendor Terkait</label>
                <select id="vendor_id" name="vendor_id" class="form-input">
                    <option value="">-- Tanpa Vendor Khusus --</option>
                    @foreach ($vendors as $v)
                        <option value="{{ $v->id }}" @selected((string) old('vendor_id', $portfolio->vendor_id ?? ($selectedVendorId ?? request('vendor_id'))) === (string) $v->id)>
                            {{ $v->name }} @if($v->category)({{ $v->category }})@endif @if($v->status !== 'active')[Nonaktif]@endif
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="category" class="form-label">Kategori</label>
                <input id="category" type="text" name="category" list="portfolio-category-list"
                       value="{{ old('category', $portfolio->category ?? '') }}"
                       placeholder="Otomatis ikuti vendor jika kosong"
                       class="form-input">
                <datalist id="portfolio-category-list">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}">
                    @endforeach
                </datalist>
            </div>

            <div>
                <label for="event_date" class="form-label">Tanggal Acara</label>
                <input id="event_date" type="date" name="event_date"
                       value="{{ old('event_date', isset($portfolio) && $portfolio->event_date ? $portfolio->event_date->format('Y-m-d') : '') }}"
                       class="form-input">
            </div>

            <div>
                <label for="location" class="form-label">Lokasi / Venue Publik</label>
                <input id="location" type="text" name="location" value="{{ old('location', $portfolio->location ?? '') }}" placeholder="Contoh: Jakarta Selatan" class="form-input">
            </div>
        </div>

        <div>
            <label for="description" class="form-label">Deskripsi Karya & Konsep</label>
            <textarea id="description" name="description" rows="5" class="form-input" placeholder="Ceritakan konsep, detail dekorasi, dan hasil karya tanpa mencantumkan data pribadi pelanggan...">{{ old('description', $portfolio->description ?? '') }}</textarea>
        </div>
    </div>

    <div class="card space-y-5 h-fit">
        <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">Publikasi & Gambar</h2>

        <div>
            <label for="status" class="form-label">Status Publikasi</label>
            <select id="status" name="status" class="form-input" required>
                <option value="draft" @selected(old('status', $portfolio->status ?? 'draft') === 'draft')>Draft (Internal Saja)</option>
                <option value="published" @selected(old('status', $portfolio->status ?? 'draft') === 'published')>Published (Tampil di Galeri)</option>
            </select>
        </div>

        <div>
            <label for="sort_order" class="form-label">Urutan Tampil (0 = Prioritas Awal)</label>
            <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $portfolio->sort_order ?? 0) }}" class="form-input">
        </div>

        <div class="space-y-2.5 rounded-lg border border-champagne/50 bg-ivory/60 p-3 text-xs text-brown">
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="is_featured" value="1"
                       @checked(old('is_featured', $portfolio->is_featured ?? false))
                       class="rounded border-champagne text-gold focus:ring-gold">
                <span>Tandai sebagai Portofolio Unggulan</span>
            </label>

            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="is_active" value="1"
                       @checked(old('is_active', $portfolio->is_active ?? true))
                       class="rounded border-champagne text-gold focus:ring-gold">
                <span>Aktif di Galeri Publik (jika dinonaktifkan, tersimpan sebagai histori)</span>
            </label>
        </div>

        <div>
            <label for="image" class="form-label">Foto Portofolio (JPG, PNG, WEBP, maks. 3MB)</label>
            <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-input text-xs">
        </div>

        @if (isset($portfolio) && $portfolio->image_url)
            <div class="space-y-2">
                <img src="{{ $portfolio->image_url }}" alt="{{ $portfolio->title }}" class="h-44 w-full rounded-xl object-cover border border-champagne/50">
                <label class="flex items-center gap-2 text-xs text-red-600 cursor-pointer">
                    <input type="checkbox" name="remove_image" value="1" class="rounded border-red-300 text-red-600">
                    Hapus gambar saat ini
                </label>
            </div>
        @endif

        <div class="pt-2 flex flex-col gap-2">
            <button type="submit" class="btn-primary w-full">Simpan Portofolio</button>
            <a href="{{ isset($portfolio) ? route('portfolios.show', $portfolio) : route('portfolios.index') }}" class="btn-secondary w-full text-center">Batal</a>
        </div>
    </div>
</div>

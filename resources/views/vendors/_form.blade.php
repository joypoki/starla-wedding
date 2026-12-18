@if ($errors->any())
    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        <p class="font-semibold mb-1">Terdapat kesalahan pada data vendor:</p>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 card space-y-4">
        <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">Informasi Utama Vendor</h2>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="form-label">Nama Vendor <span class="text-red-500">*</span></label>
                <input id="name" type="text" name="name" value="{{ old('name', $vendor->name ?? '') }}" class="form-input" required>
            </div>

            <div>
                <label for="category" class="form-label">Kategori</label>
                <input id="category" type="text" name="category" list="vendor-category-list"
                       value="{{ old('category', $vendor->category ?? '') }}"
                       placeholder="Pilih atau ketik kategori..."
                       class="form-input">
                <datalist id="vendor-category-list">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}">
                    @endforeach
                </datalist>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="city" class="form-label">Kota / Wilayah Layanan (Publik)</label>
                <input id="city" type="text" name="city" value="{{ old('city', $vendor->city ?? '') }}" placeholder="Contoh: Jakarta Selatan" class="form-input">
            </div>

            <div>
                <label for="website" class="form-label">Website Resmi</label>
                <input id="website" type="url" name="website" value="{{ old('website', $vendor->website ?? '') }}" placeholder="https://contohvendor.id" class="form-input">
            </div>
        </div>

        <div>
            <label for="services_offered" class="form-label">Layanan yang Disediakan</label>
            <textarea id="services_offered" name="services_offered" rows="3" class="form-input" placeholder="Rincikan layanan utama yang disediakan vendor...">{{ old('services_offered', $vendor->services_offered ?? '') }}</textarea>
        </div>

        <div>
            <label for="description" class="form-label">Deskripsi Vendor</label>
            <textarea id="description" name="description" rows="4" class="form-input" placeholder="Profil singkat dan keunggulan vendor...">{{ old('description', $vendor->description ?? '') }}</textarea>
        </div>

        <h3 class="font-display text-base font-semibold text-brown border-b border-champagne/40 pt-2 pb-2">Kontak & Alamat Internal</h3>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="contact_person" class="form-label">Nama PIC / Kontak</label>
                <input id="contact_person" type="text" name="contact_person" value="{{ old('contact_person', $vendor->contact_person ?? '') }}" class="form-input">
            </div>

            <div>
                <label for="phone" class="form-label">Nomor Telepon</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone', $vendor->phone ?? '') }}" placeholder="+62 812-3456-7890" class="form-input">
            </div>

            <div>
                <label for="email" class="form-label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $vendor->email ?? '') }}" placeholder="info@vendor.id" class="form-input">
            </div>
        </div>

        <div>
            <label for="address" class="form-label">Alamat Lengkap (Internal)</label>
            <textarea id="address" name="address" rows="2" class="form-input">{{ old('address', $vendor->address ?? '') }}</textarea>
        </div>
    </div>

    <div class="card space-y-5 h-fit">
        <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">Status & Media Vendor</h2>

        <div>
            <label for="status" class="form-label">Status Ketersediaan</label>
            <select id="status" name="status" class="form-input" required>
                <option value="active" @selected(old('status', $vendor->status ?? 'active') === 'active')>Aktif (Tersedia)</option>
                <option value="inactive" @selected(old('status', $vendor->status ?? 'active') === 'inactive')>Nonaktif</option>
            </select>
        </div>

        <div class="rounded-lg border border-champagne/50 bg-ivory/60 p-3">
            <label class="flex items-start gap-2.5 cursor-pointer">
                <input type="checkbox" name="is_contact_public" value="1"
                       @checked(old('is_contact_public', $vendor->is_contact_public ?? false))
                       class="mt-1 rounded border-champagne text-gold focus:ring-gold">
                <span class="text-xs text-brown">
                    <strong class="block">Izinkan Kontak Publik di Katalog</strong>
                    Secara default email, telepon, PIC, dan alamat lengkap bersifat internal dan disembunyikan dari katalog publik.
                </span>
            </label>
        </div>

        <div>
            <label for="image" class="form-label">Foto / Logo Vendor (JPG, PNG, WEBP, maks. 2MB)</label>
            <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-input text-xs">
        </div>

        @if (isset($vendor) && $vendor->image_url)
            <div class="space-y-2">
                <img src="{{ $vendor->image_url }}" alt="{{ $vendor->name }}" class="h-40 w-full rounded-xl object-cover border border-champagne/50">
                <label class="flex items-center gap-2 text-xs text-red-600 cursor-pointer">
                    <input type="checkbox" name="remove_image" value="1" class="rounded border-red-300 text-red-600">
                    Hapus foto saat ini
                </label>
            </div>
        @endif

        <div class="pt-2 flex flex-col gap-2">
            <button type="submit" class="btn-primary w-full">Simpan Data Vendor</button>
            <a href="{{ isset($vendor) ? route('vendors.show', $vendor) : route('vendors.index') }}" class="btn-secondary w-full text-center">Batal</a>
        </div>
    </div>
</div>

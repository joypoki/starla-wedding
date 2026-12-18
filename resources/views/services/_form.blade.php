@php
    $isEdit = isset($service) && $service->exists;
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

<div class="card max-w-2xl space-y-5">
    <div>
        <label for="name" class="form-label">Nama Layanan <span class="text-red-500">*</span></label>
        <input id="name"
               name="name"
               type="text"
               value="{{ old('name', $isEdit ? $service->name : '') }}"
               class="form-input"
               placeholder="Contoh: Dekorasi Pelaminan Klasik"
               required>
    </div>

    <div>
        <label for="price" class="form-label">Harga Referensi (Rp) <span class="text-red-500">*</span></label>
        <input id="price"
               name="price"
               type="number"
               step="0.01"
               min="0"
               value="{{ old('price', $isEdit ? $service->price : '0') }}"
               class="form-input"
               required>
    </div>

    <div>
        <label for="description" class="form-label">Deskripsi Layanan</label>
        <textarea id="description"
                  name="description"
                  rows="4"
                  class="form-input"
                  placeholder="Jelaskan cakupan layanan, perlengkapan, atau detail pelaksanaan...">{{ old('description', $isEdit ? $service->description : '') }}</textarea>
    </div>

    @if ($isEdit && $service->image_url)
        <div class="space-y-2">
            <img src="{{ $service->image_url }}" alt="{{ $service->name }}" class="h-40 w-60 rounded-lg object-cover border border-champagne/50">
            <label class="flex items-center gap-2 text-sm text-red-700 cursor-pointer">
                <input type="checkbox" name="remove_image" value="1" class="rounded border-red-300 text-red-600">
                <span>Hapus foto saat ini</span>
            </label>
        </div>
    @endif

    <div>
        <label for="image" class="form-label">{{ $isEdit ? 'Ganti Foto Layanan' : 'Foto Layanan (opsional)' }}</label>
        <input id="image"
               name="image"
               type="file"
               accept="image/jpeg,image/png,image/webp"
               class="block w-full text-sm text-brown file:mr-3 file:rounded-lg file:border-0 file:bg-champagne/30 file:px-3 file:py-2 file:text-xs file:font-medium file:text-brown hover:file:bg-champagne/50">
        <p class="mt-1 text-xs text-brown-light">Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</p>
    </div>

    <div class="flex items-center gap-2">
        <input type="hidden" name="is_active" value="0">
        <input id="is_active"
               name="is_active"
               type="checkbox"
               value="1"
               @checked(old('is_active', $isEdit ? $service->is_active : true))
               class="h-4 w-4 rounded border-champagne text-gold focus:ring-gold">
        <label for="is_active" class="text-sm text-brown">Layanan Aktif</label>
    </div>

    <div class="flex flex-wrap gap-3 pt-2">
        <button type="submit" class="btn-primary">
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Layanan' }}
        </button>
        <a href="{{ route('services.index') }}" class="btn-secondary">Batal</a>
    </div>
</div>

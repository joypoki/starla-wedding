<?php

namespace App\Http\Requests\Package;

use App\Models\Package;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdatePackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $routePackage = $this->route('package');
        $package      = $routePackage instanceof Package ? $routePackage : Package::find($routePackage);

        return $package !== null && ($this->user()?->can('update', $package) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $slugSource = $this->filled('slug') ? $this->input('slug') : $this->input('name');

        $services = collect($this->input('services', []))
            ->filter(fn ($item) => is_array($item) && filled($item['service_id'] ?? null))
            ->map(fn ($item) => [
                'service_id' => $item['service_id'],
                'quantity'   => filled($item['quantity'] ?? null) ? $item['quantity'] : 1,
                'notes'      => $item['notes'] ?? null,
            ])
            ->values()
            ->all();

        $this->merge([
            'slug'     => Str::slug((string) $slugSource),
            'services' => $services,
        ]);
    }

    public function rules(): array
    {
        $routePackage = $this->route('package');
        $packageId    = $routePackage instanceof Package ? $routePackage->id : $routePackage;

        return [
            'name'                   => ['required', 'string', 'max:150', Rule::unique('packages', 'name')->ignore($packageId)],
            'slug'                   => ['required', 'string', 'max:180', Rule::unique('packages', 'slug')->ignore($packageId)],
            'description'            => ['nullable', 'string'],
            'price'                  => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'guest_capacity'         => ['nullable', 'integer', 'min:1', 'max:100000'],
            'image'                  => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image'           => ['nullable', 'boolean'],
            'status'                 => ['required', 'string', Rule::in(Package::statuses())],
            'services'               => ['nullable', 'array'],
            'services.*.service_id'  => ['required', 'integer', 'distinct', Rule::exists('services', 'id')->whereNull('deleted_at')],
            'services.*.quantity'    => ['required', 'integer', 'min:1', 'max:1000'],
            'services.*.notes'       => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'                  => 'Nama paket wajib diisi.',
            'name.unique'                    => 'Nama paket sudah digunakan.',
            'slug.unique'                    => 'Slug paket sudah digunakan.',
            'price.required'                 => 'Harga paket wajib diisi.',
            'price.numeric'                  => 'Harga paket harus berupa angka.',
            'price.min'                      => 'Harga paket tidak boleh negatif.',
            'guest_capacity.integer'         => 'Kapasitas tamu harus berupa bilangan bulat.',
            'guest_capacity.min'             => 'Kapasitas tamu minimal 1 orang.',
            'image.image'                    => 'File harus berupa gambar yang valid.',
            'image.mimes'                    => 'Format gambar harus jpg, jpeg, png, atau webp.',
            'image.max'                      => 'Ukuran gambar maksimal 2MB.',
            'services.*.service_id.distinct' => 'Layanan yang dipilih tidak boleh duplikat.',
        ];
    }
}

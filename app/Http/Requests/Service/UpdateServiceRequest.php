<?php

namespace App\Http\Requests\Service;

use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;

class UpdateServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $routeService = $this->route('service');
        $service      = $routeService instanceof Service ? $routeService : Service::find($routeService);

        return $service !== null && ($this->user()?->can('update', $service) ?? false);
    }

    public function rules(): array
    {
        return [
            'name'         => ['required', 'string', 'max:150'],
            'description'  => ['nullable', 'string'],
            'price'        => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'image'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
            'is_active'    => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'Nama layanan wajib diisi.',
            'price.required' => 'Harga layanan wajib diisi.',
            'price.numeric'  => 'Harga layanan harus berupa angka.',
            'price.min'      => 'Harga layanan tidak boleh negatif.',
            'image.image'    => 'File harus berupa gambar yang valid.',
            'image.mimes'    => 'Format gambar harus jpg, jpeg, png, atau webp.',
            'image.max'      => 'Ukuran gambar maksimal 2MB.',
        ];
    }
}

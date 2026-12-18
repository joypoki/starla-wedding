<?php

namespace App\Http\Requests\Vendor;

use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $routeVendor = $this->route('vendor');
        $vendor      = $routeVendor instanceof Vendor ? $routeVendor : Vendor::find($routeVendor);

        return $vendor !== null && ($this->user()?->can('update', $vendor) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'category'          => Vendor::normalizeCategory($this->input('category')),
            'is_contact_public' => $this->boolean('is_contact_public'),
            'remove_image'      => $this->boolean('remove_image'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name'              => ['required', 'string', 'max:150', 'not_regex:/<\s*script/i'],
            'category'          => ['nullable', 'string', 'max:100', 'not_regex:/<\s*script/i'],
            'contact_person'    => ['nullable', 'string', 'max:150', 'not_regex:/<\s*script/i'],
            'phone'             => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'email'             => ['nullable', 'email:rfc', 'max:150'],
            'website'           => ['nullable', 'url:http,https', 'max:255'],
            'city'              => ['nullable', 'string', 'max:120', 'not_regex:/<\s*script/i'],
            'address'           => ['nullable', 'string', 'max:1000', 'not_regex:/<\s*script/i'],
            'description'       => ['nullable', 'string', 'max:3000', 'not_regex:/<\s*script/i'],
            'services_offered'  => ['nullable', 'string', 'max:3000', 'not_regex:/<\s*script/i'],
            'image'             => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image'      => ['boolean'],
            'status'            => ['required', 'string', Rule::in(Vendor::statuses())],
            'is_contact_public' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama vendor wajib diisi.',
            'phone.regex'   => 'Format nomor telepon vendor tidak valid (7-20 karakter angka/+/-/spasi).',
            'email.email'   => 'Format email vendor tidak valid.',
            'website.url'   => 'Website vendor harus berupa URL valid (http:// atau https://).',
            'image.image'   => 'File harus berupa gambar yang valid.',
            'image.mimes'   => 'Format foto vendor harus jpg, jpeg, png, atau webp.',
            'image.max'     => 'Ukuran foto vendor maksimal 2MB.',
        ];
    }
}

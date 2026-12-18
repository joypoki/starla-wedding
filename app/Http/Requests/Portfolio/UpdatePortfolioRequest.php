<?php

namespace App\Http\Requests\Portfolio;

use App\Models\Portfolio;
use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdatePortfolioRequest extends FormRequest
{
    public function authorize(): bool
    {
        $routePortfolio = $this->route('portfolio');
        $portfolio      = $routePortfolio instanceof Portfolio ? $routePortfolio : Portfolio::find($routePortfolio);

        return $portfolio !== null && ($this->user()?->can('update', $portfolio) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $slugSource = $this->filled('slug') ? $this->input('slug') : $this->input('title');

        $this->merge([
            'slug'         => Str::slug((string) $slugSource),
            'category'     => Vendor::normalizeCategory($this->input('category')),
            'is_featured'  => $this->boolean('is_featured'),
            'is_active'    => $this->boolean('is_active'),
            'remove_image' => $this->boolean('remove_image'),
            'sort_order'   => $this->filled('sort_order') ? (int) $this->input('sort_order') : 0,
        ]);
    }

    public function rules(): array
    {
        $routePortfolio = $this->route('portfolio');
        $portfolioId    = $routePortfolio instanceof Portfolio ? $routePortfolio->id : $routePortfolio;

        return [
            'vendor_id'    => ['nullable', 'integer', Rule::exists('vendors', 'id')->whereNull('deleted_at')],
            'title'        => ['required', 'string', 'max:150', 'not_regex:/<\s*script/i'],
            'slug'         => ['required', 'string', 'max:180', Rule::unique('portfolios', 'slug')->ignore($portfolioId)],
            'category'     => ['nullable', 'string', 'max:100', 'not_regex:/<\s*script/i'],
            'description'  => ['nullable', 'string', 'max:5000', 'not_regex:/<\s*script/i'],
            'image'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_image' => ['boolean'],
            'event_date'   => ['nullable', 'date'],
            'location'     => ['nullable', 'string', 'max:150', 'not_regex:/<\s*script/i'],
            'is_featured'  => ['boolean'],
            'sort_order'   => ['integer', 'min:0', 'max:99999'],
            'status'       => ['required', 'string', Rule::in(Portfolio::statuses())],
            'is_active'    => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul portofolio wajib diisi.',
            'slug.unique'    => 'Slug portofolio sudah digunakan.',
            'image.image'    => 'File harus berupa gambar yang valid.',
            'image.mimes'    => 'Format gambar portofolio harus jpg, jpeg, png, atau webp.',
            'image.max'      => 'Ukuran gambar portofolio maksimal 3MB.',
        ];
    }
}

<?php

namespace App\Http\Requests\Report;

use App\Services\PeriodFilterService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->is_active;
    }

    public function rules(): array
    {
        return [
            'period'      => ['nullable', 'string', Rule::in(array_keys(PeriodFilterService::PRESETS))],
            'start_date'  => ['nullable', 'date'],
            'end_date'    => ['nullable', 'date', 'after_or_equal:start_date'],
            'status'      => ['nullable', 'string', 'max:40'],
            'package_id'  => ['nullable', 'integer'],
            'customer_id' => ['nullable', 'integer'],
            'user_id'     => ['nullable', 'integer'],
            'role_id'     => ['nullable', 'integer'],
            'module'      => ['nullable', 'string', 'max:50'],
            'date_basis'  => ['nullable', 'string', Rule::in(['created_at', 'event_date'])],
        ];
    }

    public function messages(): array
    {
        return [
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
            'start_date.date'         => 'Format tanggal mulai tidak valid.',
            'end_date.date'           => 'Format tanggal akhir tidak valid.',
        ];
    }
}

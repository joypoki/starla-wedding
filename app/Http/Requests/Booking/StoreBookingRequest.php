<?php

namespace App\Http\Requests\Booking;

use App\Models\Booking;
use App\Models\Package;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Booking::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'package_id'     => [
                'required',
                'integer',
                Rule::exists('packages', 'id')
                    ->where('status', Package::STATUS_ACTIVE)
                    ->whereNull('deleted_at'),
            ],
            'phone'          => ['required', 'string', 'regex:/^[0-9+\-\s()]{8,20}$/', 'max:20'],
            'partner_name'   => ['nullable', 'string', 'max:150'],
            'event_date'     => ['required', 'date', 'after:today'],
            'event_time'     => ['nullable', 'date_format:H:i'],
            'event_location' => ['required', 'string', 'min:5', 'max:1000'],
            'guest_count'    => ['required', 'integer', 'min:1', 'max:100000'],
            'notes'          => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('package_id')) {
                return;
            }

            $package = Package::find($this->input('package_id'));

            if (! $package || ! $package->isActive()) {
                $validator->errors()->add('package_id', 'Paket wedding tidak tersedia atau tidak aktif.');
                return;
            }

            $guestCount = (int) $this->input('guest_count', 0);

            if ($package->guest_capacity !== null && $guestCount > $package->guest_capacity) {
                $validator->errors()->add(
                    'guest_count',
                    "Jumlah tamu melebihi kapasitas maksimal paket ({$package->guest_capacity} orang)."
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'package_id.required'     => 'Paket wedding wajib dipilih.',
            'package_id.exists'       => 'Paket yang dipilih tidak tersedia atau belum aktif.',
            'phone.required'          => 'Nomor telepon wajib diisi.',
            'phone.regex'             => 'Format nomor telepon tidak valid (8–20 karakter angka/tanda + -).',
            'event_date.required'     => 'Tanggal acara wajib diisi.',
            'event_date.date'         => 'Format tanggal acara tidak valid.',
            'event_date.after'        => 'Tanggal acara harus lebih dari hari ini.',
            'event_time.date_format'  => 'Format waktu acara harus JJ:MM (contoh: 10:00).',
            'event_location.required' => 'Lokasi acara wajib diisi.',
            'event_location.min'      => 'Lokasi acara minimal 5 karakter.',
            'guest_count.required'    => 'Perkiraan jumlah tamu wajib diisi.',
            'guest_count.integer'     => 'Jumlah tamu harus berupa bilangan bulat.',
            'guest_count.min'         => 'Jumlah tamu minimal 1 orang.',
        ];
    }
}

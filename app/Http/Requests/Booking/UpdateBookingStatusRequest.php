<?php

namespace App\Http\Requests\Booking;

use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookingStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $routeBooking = $this->route('booking');
        $booking      = $routeBooking instanceof Booking ? $routeBooking : Booking::find($routeBooking);

        return $booking !== null && ($this->user()?->can('updateStatus', $booking) ?? false);
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([
                    Booking::STATUS_CONFIRMED,
                    Booking::STATUS_REJECTED,
                    Booking::STATUS_CANCELLED,
                ]),
            ],
            'reason' => [
                'nullable',
                'string',
                'max:1000',
                Rule::requiredIf(fn () => $this->input('status') === Booking::STATUS_REJECTED),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status tujuan wajib dipilih.',
            'status.in'       => 'Status tujuan tidak valid.',
            'reason.required' => 'Alasan penolakan wajib diisi saat menolak pengajuan booking.',
        ];
    }
}

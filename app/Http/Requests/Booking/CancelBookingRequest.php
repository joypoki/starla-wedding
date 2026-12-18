<?php

namespace App\Http\Requests\Booking;

use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;

class CancelBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $routeBooking = $this->route('booking');
        $booking      = $routeBooking instanceof Booking ? $routeBooking : Booking::find($routeBooking);

        return $booking !== null && ($this->user()?->can('cancel', $booking) ?? false);
    }

    public function rules(): array
    {
        return [
            'cancellation_reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

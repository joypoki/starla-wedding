<?php

namespace App\Http\Requests\Payment;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $routePayment = $this->route('payment');
        $payment      = $routePayment instanceof Payment ? $routePayment : Payment::find($routePayment);

        return $payment !== null && ($this->user()?->can('verify', $payment) ?? false);
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in(['verify', 'reject'])],
            'rejection_reason' => [
                'nullable',
                'string',
                'max:1000',
                Rule::requiredIf(fn () => $this->input('decision') === 'reject'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required'         => 'Keputusan verifikasi wajib dipilih.',
            'decision.in'               => 'Keputusan verifikasi tidak valid.',
            'rejection_reason.required' => 'Alasan penolakan wajib diisi saat menolak pembayaran.',
        ];
    }
}

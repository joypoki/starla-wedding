<?php

namespace App\Http\Requests\Invoice;

use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;

class CancelInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $routeInvoice = $this->route('invoice');
        $invoice      = $routeInvoice instanceof Invoice ? $routeInvoice : Invoice::find($routeInvoice);

        return $invoice !== null && ($this->user()?->can('cancel', $invoice) ?? false);
    }

    public function rules(): array
    {
        return [
            'cancellation_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'cancellation_reason.required' => 'Alasan pembatalan invoice wajib diisi.',
            'cancellation_reason.min'      => 'Alasan pembatalan minimal 5 karakter.',
        ];
    }
}

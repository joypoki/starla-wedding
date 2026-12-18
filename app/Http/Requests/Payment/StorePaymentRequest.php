<?php

namespace App\Http\Requests\Payment;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $routeInvoice = $this->route('invoice');
        $invoice      = $routeInvoice instanceof Invoice ? $routeInvoice : Invoice::find($routeInvoice);

        return $invoice !== null && ($this->user()?->can('submitPayment', $invoice) ?? false);
    }

    public function rules(): array
    {
        return [
            'amount'           => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'payment_method'   => ['required', 'string', Rule::in(array_keys(Payment::paymentMethods()))],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'payment_date'     => ['required', 'date', 'before_or_equal:now'],
            'proof_image'      => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'notes'            => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('amount') || $validator->errors()->has('proof_image')) {
                return;
            }

            $routeInvoice = $this->route('invoice');
            $invoice      = $routeInvoice instanceof Invoice ? $routeInvoice : Invoice::find($routeInvoice);

            if (! $invoice) {
                return;
            }

            $amountCents    = Invoice::toCents((string) $this->input('amount'));
            $availableCents = $invoice->availableToSubmitCents();

            if ($amountCents <= 0) {
                $validator->errors()->add('amount', 'Nominal pembayaran harus lebih dari nol.');
                return;
            }

            if ($amountCents > $availableCents) {
                $maxFormatted = number_format((float) Invoice::fromCents($availableCents), 0, ',', '.');
                $validator->errors()->add(
                    'amount',
                    "Nominal pembayaran melebihi sisa saldo yang tersedia (maksimal Rp {$maxFormatted})."
                );
            }

            $file = $this->file('proof_image');
            if ($file) {
                $ext = strtolower((string) $file->getClientOriginalExtension());
                if ($ext === 'pdf') {
                    $handle = @fopen($file->getRealPath(), 'rb');
                    $header = $handle ? fread($handle, 5) : '';
                    if ($handle) {
                        fclose($handle);
                    }
                    if ($header !== '%PDF-') {
                        $validator->errors()->add('proof_image', 'File PDF bukti pembayaran tidak valid.');
                    }
                } elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $raw       = @file_get_contents($file->getRealPath());
                    $imageInfo = $raw !== false ? @getimagesizefromstring($raw) : false;
                    $img       = ($raw !== false && function_exists('imagecreatefromstring')) ? @imagecreatefromstring($raw) : false;

                    if ($imageInfo === false || $img === false) {
                        $validator->errors()->add('proof_image', 'File gambar bukti pembayaran tidak valid atau rusak.');
                    }

                    if ($img !== false) {
                        imagedestroy($img);
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'amount.required'              => 'Nominal pembayaran wajib diisi.',
            'amount.numeric'               => 'Nominal pembayaran harus berupa angka.',
            'amount.gt'                    => 'Nominal pembayaran harus lebih besar dari nol.',
            'payment_method.required'      => 'Metode pembayaran wajib dipilih.',
            'payment_method.in'            => 'Metode pembayaran tidak tersedia.',
            'payment_date.required'        => 'Tanggal transfer wajib diisi.',
            'payment_date.before_or_equal' => 'Tanggal transfer tidak boleh di masa depan.',
            'proof_image.required'         => 'Bukti pembayaran wajib diunggah.',
            'proof_image.mimes'            => 'Bukti pembayaran harus berformat JPG, JPEG, PNG, WEBP, atau PDF.',
            'proof_image.max'              => 'Ukuran bukti pembayaran maksimal 4 MB.',
        ];
    }
}

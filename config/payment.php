<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Manual Bank Transfer Configuration
    |--------------------------------------------------------------------------
    |
    | Configure bank account details via environment variables. Avoid hardcoding
    | real or fictitious financial account numbers in source code.
    |
    */
    'manual_transfer' => [
        'bank_name'      => env('PAYMENT_BANK_NAME'),
        'account_number' => env('PAYMENT_ACCOUNT_NUMBER'),
        'account_holder' => env('PAYMENT_ACCOUNT_HOLDER'),
        'instructions'   => env(
            'PAYMENT_INSTRUCTIONS',
            'Silakan transfer sesuai nominal pengajuan, cantumkan nomor invoice pada berita acara transfer, lalu unggah bukti transfer.'
        ),
    ],

    'invoice_due_days' => (int) env('PAYMENT_INVOICE_DUE_DAYS', 14),
];

<?php

return [
    // Comma separated: paystack, flutterwave, bachs, stripe, fake.
    // "fake" lets anyone add money without paying, so it is ignored in production.
    'gateways' => array_values(array_filter(array_map('trim', explode(',', (string) env('PAYMENT_GATEWAYS', 'fake'))))),

    // Flat fees in naira, e.g. "10" or "10.50". "0" means free.
    'fees' => [
        'transfer' => env('WALLET_TRANSFER_FEE', '0'),
        'withdrawal' => env('WALLET_WITHDRAWAL_FEE', '50'),
    ],
];

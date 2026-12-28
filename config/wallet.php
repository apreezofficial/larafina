<?php

return [
    // Comma separated: paystack, flutterwave, bachs, stripe, fake.
    // "fake" lets anyone add money without paying, so it is ignored in production.
    'gateways' => array_values(array_filter(array_map('trim', explode(',', (string) env('PAYMENT_GATEWAYS', 'fake'))))),
];

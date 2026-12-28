<?php

return [
    // "fake" lets anyone add money without paying, so it refuses to run in production.
    'provider' => env('PAYMENT_PROVIDER', 'fake'),
];

<?php

return [
    // log, termii or twilio. "log" writes the message to the log and is refused in production.
    'driver' => env('SMS_DRIVER', 'log'),

    'termii' => [
        'key' => env('TERMII_API_KEY'),
        'sender' => env('TERMII_SENDER_ID'),
        // Your dashboard shows the base URL for your account.
        'url' => env('TERMII_URL', 'https://api.ng.termii.com'),
    ],

    'twilio' => [
        'sid' => env('TWILIO_ACCOUNT_SID'),
        'token' => env('TWILIO_AUTH_TOKEN'),
        'from' => env('TWILIO_FROM'),
    ],
];

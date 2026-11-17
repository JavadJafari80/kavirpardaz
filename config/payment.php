<?php

return [
    // Active gateway adapter: sandbox | sadad (extend via GatewayManager).
    'default_gateway' => env('PAYMENT_GATEWAY', 'sandbox'),

    'sadad' => [
        // Real credentials live ONLY in the environment (.env). Never commit them.
        'merchant_id' => env('SADAD_MERCHANT_ID'),
        'terminal_id' => env('SADAD_TERMINAL_ID'),
        'transaction_key' => env('SADAD_TRANSACTION_KEY'),
        'identity' => env('SADAD_IDENTITY'),
        'api_url' => env('SADAD_API_URL', 'https://sadad.shaparak.ir/api/v0/'),
        // Server-to-server verification endpoint (Advice).
        'verify_url' => env('SADAD_VERIFY_URL', 'https://sadad.shaparak.ir/api/v0/Payment/Advice'),
    ],

    'sandbox' => [
        // Signs the mock gateway callbacks so the flow is testable end-to-end.
        'secret' => env('PAYMENT_SANDBOX_SECRET', 'sandbox-secret-change-me'),
    ],

    'max_amount' => env('PAYMENT_MAX_AMOUNT', 500000000),
    'timeout' => env('PAYMENT_TIMEOUT', 30),
    'retry_count' => env('PAYMENT_RETRY_COUNT', 3),
];

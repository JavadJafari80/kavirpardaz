<?php

return [
    // Active gateway adapter: sandbox | zarinpal | sadad (overridable via site settings).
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

    'zarinpal' => [
        // Prefer site settings; env is the fallback for deploys without DB override.
        'merchant_id' => env('ZARINPAL_MERCHANT_ID'),
        'sandbox' => filter_var(env('ZARINPAL_SANDBOX', true), FILTER_VALIDATE_BOOLEAN),
        // IRR = Rial, IRT = Toman (ZarinPal v4 currency field).
        'currency' => env('ZARINPAL_CURRENCY', 'IRR'),
        'api_url' => env('ZARINPAL_API_URL', 'https://payment.zarinpal.com/pg/v4/payment'),
        'start_pay_url' => env('ZARINPAL_START_PAY_URL', 'https://payment.zarinpal.com/pg/StartPay'),
        'sandbox_api_url' => env('ZARINPAL_SANDBOX_API_URL', 'https://sandbox.zarinpal.com/pg/v4/payment'),
        'sandbox_start_pay_url' => env('ZARINPAL_SANDBOX_START_PAY_URL', 'https://sandbox.zarinpal.com/pg/StartPay'),
    ],

    'sandbox' => [
        // Signs the mock gateway callbacks so the flow is testable end-to-end.
        'secret' => env('PAYMENT_SANDBOX_SECRET', 'sandbox-secret-change-me'),
    ],

    'max_amount' => env('PAYMENT_MAX_AMOUNT', 500000000),
    'timeout' => env('PAYMENT_TIMEOUT', 30),
    'retry_count' => env('PAYMENT_RETRY_COUNT', 3),
];

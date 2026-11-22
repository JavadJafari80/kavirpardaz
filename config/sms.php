<?php

return [
    // Active provider: log | smsir (extendable later).
    'default' => env('SMS_PROVIDER', 'smsir'),

    'enabled' => filter_var(env('SMS_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    'smsir' => [
        'api_key' => env('SMSIR_API_KEY'),
        'line_number' => env('SMSIR_LINE_NUMBER'),
        // Official REST API v1 — verify + bulk.
        'base_url' => env('SMSIR_BASE_URL', 'https://api.sms.ir/v1'),
        'timeout' => (int) env('SMSIR_TIMEOUT', 20),
    ],

    'queue' => [
        'connection' => env('SMS_QUEUE_CONNECTION', env('QUEUE_CONNECTION', 'database')),
        'retry' => [
            'tries' => (int) env('SMS_RETRY_TRIES', 3),
            'backoff' => [30, 120, 300],
        ],
    ],
];

<?php

return [
    // All credentials come from the environment only (.env) — never hardcode
    // merchant/terminal/key values in the repository.
    'merchantId' => env('SADAD_MERCHANT_ID'),
    'terminalId' => env('SADAD_TERMINAL_ID'),
    'terminalKey' => env('SADAD_TRANSACTION_KEY'),
    'identity' => env('SADAD_IDENTITY'),
];

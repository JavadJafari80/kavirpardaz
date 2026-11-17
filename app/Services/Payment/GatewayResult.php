<?php

namespace App\Services\Payment;

/**
 * Normalised result of the gateway verification (server-to-server).
 */
class GatewayResult
{
    public function __construct(
        public readonly bool $success,
        public readonly bool $cancelled = false,
        public readonly ?string $gatewayTransactionId = null,
        public readonly ?string $message = null,
        public readonly array $raw = [],
    ) {}

    public static function success(?string $gatewayTransactionId = null, ?string $message = null, array $raw = []): self
    {
        return new self(true, false, $gatewayTransactionId, $message, $raw);
    }

    public static function failed(?string $message = null, array $raw = []): self
    {
        return new self(false, false, null, $message, $raw);
    }

    public static function cancelled(?string $message = null, array $raw = []): self
    {
        return new self(false, true, null, $message ?? 'پرداخت توسط کاربر لغو شد.', $raw);
    }
}

<?php

namespace App\Contracts;

/**
 * Minimal contract payment gateways need — independent of shared Order/Payment tables.
 */
interface GatewayPayable
{
    public function gatewayTransactionReference(): string;

    public function gatewayAmount(): string;

    public function gatewayName(): ?string;

    public function gatewayReturnKey(): int|string;
}

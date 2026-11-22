<?php

namespace App\Services\Payment;

use App\Contracts\GatewayPayable;

/**
 * Contract every payment gateway adapter implements.
 *
 * createPaymentRequest prepares the hand-off to the bank page and returns
 * either a redirect URL or form fields to POST. verifyPayment performs the
 * authoritative server-to-server verification — a payment is only ever
 * confirmed through this method, never from URL parameters alone.
 */
interface PaymentGatewayInterface
{
    /**
     * @return array{redirect_url: string, method: string, fields: array<string, string>}
     */
    public function createPaymentRequest(GatewayPayable $payment, ?string $returnUrl = null): array;

    public function verifyPayment(GatewayPayable $payment, array $callbackData): GatewayResult;
}

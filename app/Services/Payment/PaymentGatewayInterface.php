<?php

namespace App\Services\Payment;

use App\Models\Payment;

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
     *                                                                                    method is "GET" (redirect) or "POST" (auto-submitted form).
     */
    public function createPaymentRequest(Payment $payment): array;

    /**
     * Verifies the callback payload against the gateway. Implementations must
     * never trust the payload without their own authoritative check.
     */
    public function verifyPayment(Payment $payment, array $callbackData): GatewayResult;
}

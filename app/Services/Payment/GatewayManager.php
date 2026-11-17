<?php

namespace App\Services\Payment;

use App\Models\Payment;
use InvalidArgumentException;

/**
 * Resolves the configured gateway adapter by name. The gateway name lives in
 * config (PAYMENT_GATEWAY) or on the payment row — never hardcoded in order
 * logic.
 */
class GatewayManager
{
    /** @var array<string, class-string<PaymentGatewayInterface>> */
    private const ADAPTERS = [
        'sandbox' => Gateways\SandboxGateway::class,
        'sadad' => Gateways\SadadGateway::class,
    ];

    public function gateway(?string $name = null): PaymentGatewayInterface
    {
        $name = $name ?: (string) config('payment.default_gateway', 'sandbox');

        if (! isset(self::ADAPTERS[$name])) {
            throw new InvalidArgumentException('درگاه پرداخت «'.$name.'» تعریف نشده است.');
        }

        return app(self::ADAPTERS[$name]);
    }

    public function forPayment(Payment $payment): PaymentGatewayInterface
    {
        return $this->gateway($payment->gateway ?: null);
    }

    /**
     * @return array<string, string> adapter name => label
     */
    public function adapters(): array
    {
        return array_map(fn (string $class) => $class, self::ADAPTERS);
    }
}

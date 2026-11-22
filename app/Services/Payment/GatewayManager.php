<?php

namespace App\Services\Payment;

use App\Contracts\GatewayPayable;
use InvalidArgumentException;

/**
 * Resolves the configured gateway adapter by name. The gateway name lives in
 * config / site settings or on the payment row — never hardcoded in order logic.
 */
class GatewayManager
{
    /** @var array<string, class-string<PaymentGatewayInterface>> */
    private const ADAPTERS = [
        'sandbox' => Gateways\SandboxGateway::class,
        'zarinpal' => Gateways\ZarinPalGateway::class,
        'sadad' => Gateways\SadadGateway::class,
    ];

    public function gateway(?string $name = null): PaymentGatewayInterface
    {
        $name = $name ?: PaymentSettings::activeGateway();

        if (! isset(self::ADAPTERS[$name])) {
            throw new InvalidArgumentException('درگاه پرداخت «'.$name.'» تعریف نشده است.');
        }

        if (! PaymentSettings::isEnabled($name)) {
            throw new InvalidArgumentException('درگاه پرداخت «'.$name.'» در تنظیمات سایت غیرفعال است.');
        }

        return app(self::ADAPTERS[$name]);
    }

    public function forPayment(GatewayPayable $payment): PaymentGatewayInterface
    {
        return $this->gateway($payment->gatewayName() ?: null);
    }

    /**
     * @return array<string, string> adapter name => Persian label
     */
    public function registered(): array
    {
        $labels = PaymentSettings::allGatewayLabels();
        $out = [];

        foreach (array_keys(self::ADAPTERS) as $name) {
            $out[$name] = $labels[$name] ?? $name;
        }

        return $out;
    }

    /**
     * @return array<string, string> adapter name => class
     */
    public function adapters(): array
    {
        return array_map(fn (string $class) => $class, self::ADAPTERS);
    }
}

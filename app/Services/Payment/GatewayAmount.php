<?php

namespace App\Services\Payment;

use App\Contracts\GatewayPayable;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Model;
use Packages\Sales\Models\Order;
use Packages\Settings\Helpers\SettingsHelper;
use Packages\Nfc\Models\NfcPayment;
use Packages\Store\Models\StorePayment;
use RuntimeException;

/**
 * Converts a payment's stored order amount into the rial amount sent to the bank.
 * The converted value is frozen on the payment row so later setting changes
 * and callbacks never convert the amount a second time.
 */
class GatewayAmount
{
    public const RIAL = 'IRR';

    public const TOMAN = 'IRT';

    public const SECTION_SOFTWARE = 'software';

    public const SECTION_STORE = 'store';

    public const SECTION_CONSULTATION = 'consultation';

    public const SECTION_WALLET = 'wallet';

    public const SECTION_EDUCATION = 'education';

    public const SECTION_HARDWARE = 'hardware';

    public const SECTION_NFC = 'nfc';

    /** @var array<string, string> */
    public const SECTION_SETTING_KEYS = [
        self::SECTION_SOFTWARE => 'payment_currency_software',
        self::SECTION_STORE => 'payment_currency_store',
        self::SECTION_CONSULTATION => 'payment_currency_consultation',
        self::SECTION_WALLET => 'payment_currency_wallet',
        self::SECTION_EDUCATION => 'payment_currency_education',
        self::SECTION_HARDWARE => 'payment_currency_hardware',
        self::SECTION_NFC => 'payment_currency_nfc',
    ];

    /** @var array<string, string> */
    public const SECTION_DEFAULTS = [
        self::SECTION_SOFTWARE => self::RIAL,
        self::SECTION_STORE => self::TOMAN,
        self::SECTION_CONSULTATION => self::TOMAN,
        self::SECTION_WALLET => self::TOMAN,
        self::SECTION_EDUCATION => self::TOMAN,
        self::SECTION_HARDWARE => self::TOMAN,
        self::SECTION_NFC => self::TOMAN,
    ];

    public function prepare(GatewayPayable $payment): int
    {
        $model = $this->model($payment);

        if ($model->getAttribute('gateway_amount') !== null) {
            return (int) $model->getAttribute('gateway_amount');
        }

        $unit = $this->unitFor($payment);
        $rial = $this->toRial($this->wholeUnits((string) $model->getAttribute('amount')), $unit);

        $model->forceFill([
            'gateway_amount' => $rial,
            'source_currency' => $unit,
        ])->save();

        return $rial;
    }

    /**
     * Amount used for gateway request and callback verification.
     * A payment that already stored its rial amount keeps that frozen value.
     * Legacy in-flight payments without a stored rial amount keep the raw
     * amount that was sent before this conversion existed.
     */
    public function amountForGateway(GatewayPayable $payment): int
    {
        $model = $this->model($payment);
        $stored = $model->getAttribute('gateway_amount');

        if ($stored !== null && $stored !== '') {
            return (int) $stored;
        }

        return $this->wholeUnits((string) $payment->gatewayAmount());
    }

    public function matchesBankAmount(GatewayPayable $payment, mixed $bankAmount): bool
    {
        if ($bankAmount === null || $bankAmount === '') {
            return false;
        }

        if (! is_numeric($bankAmount)) {
            return false;
        }

        return (int) $bankAmount === $this->amountForGateway($payment);
    }

    public function toRial(int $amount, string $unit): int
    {
        if ($amount < 0) {
            throw new RuntimeException('مبلغ پرداخت نمی‌تواند منفی باشد.');
        }

        if ($unit === self::RIAL) {
            return $amount;
        }

        if ($unit === self::TOMAN) {
            if ($amount > intdiv(PHP_INT_MAX, 10)) {
                throw new RuntimeException('مبلغ پرداخت از محدوده مجاز تبدیل به ریال خارج است.');
            }

            return $amount * 10;
        }

        throw new RuntimeException('واحد پولی پرداخت معتبر نیست.');
    }

    public function unitFor(GatewayPayable $payment): string
    {
        $section = $this->sectionFor($payment);
        $key = self::SECTION_SETTING_KEYS[$section];
        $default = self::SECTION_DEFAULTS[$section];
        $stored = SettingsHelper::get($key, $default);

        return is_string($stored) && in_array($stored, [self::RIAL, self::TOMAN], true)
            ? $stored
            : $default;
    }

    public function sectionFor(GatewayPayable $payment): string
    {
        if ($payment instanceof StorePayment) {
            return self::SECTION_STORE;
        }

        if ($payment instanceof NfcPayment) {
            return self::SECTION_NFC;
        }

        if (! $payment instanceof Payment) {
            throw new RuntimeException('نوع پرداخت برای تعیین واحد پولی شناخته نشد.');
        }

        $payment->loadMissing('order');
        $source = $payment->order?->source;

        return match ($source) {
            Order::SOURCE_CONSULTATION => self::SECTION_CONSULTATION,
            Order::SOURCE_WALLET_TOPUP => self::SECTION_WALLET,
            Order::SOURCE_EDUCATION => self::SECTION_EDUCATION,
            Order::SOURCE_HARDWARE => self::SECTION_HARDWARE,
            default => self::SECTION_SOFTWARE,
        };
    }

    public function wholeUnits(string $amount): int
    {
        $normalized = trim($amount);

        if (! preg_match('/^\d+(?:\.0+)?$/', $normalized)) {
            throw new RuntimeException('مبلغ پرداخت باید عدد صحیح باشد.');
        }

        return (int) $normalized;
    }

    private function model(GatewayPayable $payment): Model
    {
        if (! $payment instanceof Model) {
            throw new RuntimeException('پرداخت قابل ذخیره برای درگاه نیست.');
        }

        return $payment;
    }
}

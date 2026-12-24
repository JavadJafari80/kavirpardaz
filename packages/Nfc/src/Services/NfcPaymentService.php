<?php

namespace Packages\Nfc\Services;

use App\Services\Payment\GatewayManager;
use App\Services\Payment\GatewayResult;
use App\Services\Payment\PaymentSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Packages\Nfc\Models\NfcCard;
use Packages\Nfc\Models\NfcCardEvent;
use Packages\Nfc\Models\NfcPayment;

class NfcPaymentService
{
    public function __construct(
        private GatewayManager $gateways,
        private NfcCardService $cards,
        private NfcNotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function start(NfcCard $card, array $input): NfcPayment
    {
        if (! NfcSettings::enabled() || ! $card->isPubliclyVisible() || ! $card->payment_enabled) {
            throw ValidationException::withMessages(['payment' => 'پرداخت این کارت فعال نیست.']);
        }

        $settings = array_merge($this->cards->defaultPaymentSettings(), $card->payment_settings ?? []);
        $amount = $this->resolveAmount($settings, $input['amount'] ?? null);
        $name = trim((string) ($input['payer_name'] ?? ''));
        $mobile = $this->cards->normalizeMobile($input['payer_mobile'] ?? null);
        $description = trim((string) ($input['description'] ?? ''));

        if (($settings['collect_name'] ?? true) && ($settings['require_name'] ?? true) && $name === '') {
            throw ValidationException::withMessages(['payer_name' => 'نام پرداخت‌کننده الزامی است.']);
        }
        if (($settings['collect_mobile'] ?? true) && ($settings['require_mobile'] ?? true) && ! $this->validMobile($mobile)) {
            throw ValidationException::withMessages(['payer_mobile' => 'شماره موبایل معتبر وارد کنید.']);
        }
        if (($settings['collect_description'] ?? true) && ($settings['require_description'] ?? false) && $description === '') {
            throw ValidationException::withMessages(['description' => 'توضیحات پرداخت الزامی است.']);
        }

        $gateway = $settings['gateway'] ?: PaymentSettings::activeGateway();
        $this->gateways->gateway($gateway);

        $payment = NfcPayment::query()->create([
            'transaction_reference' => 'NFC-'.now()->format('YmdHis').'-'.strtoupper(Str::random(8)),
            'receipt_token' => Str::random(48),
            'receipt_code' => 'R'.strtoupper(Str::random(10)),
            'nfc_card_id' => $card->id,
            'payment_source' => 'nfc',
            'card_code' => $card->code,
            'card_name' => $card->admin_title,
            'owner_name' => $card->fullName(),
            'owner_user_id' => $card->user_id,
            'payer_name' => $name !== '' ? $name : 'پرداخت‌کننده',
            'payer_mobile' => $mobile ?: '',
            'amount' => $amount,
            'currency' => 'IRT',
            'description' => $description !== '' ? $description : null,
            'gateway' => $gateway,
            'status' => NfcPayment::STATUS_PENDING,
        ]);

        NfcCardEvent::query()->create([
            'nfc_card_id' => $card->id,
            'event_type' => 'payment_start',
            'meta' => ['payment_id' => $payment->id],
            'created_at' => now(),
        ]);

        return $payment;
    }

    public function confirm(NfcPayment $payment, GatewayResult $result): NfcPayment
    {
        return DB::transaction(function () use ($payment, $result) {
            /** @var NfcPayment $locked */
            $locked = NfcPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === NfcPayment::STATUS_SUCCESS) {
                return $locked;
            }

            if (! $result->success) {
                return $locked;
            }

            $locked->update([
                'status' => NfcPayment::STATUS_SUCCESS,
                'ref_id' => $result->gatewayTransactionId,
                'tracking_code' => $result->gatewayTransactionId,
                'verify_response' => $result->raw,
                'paid_at' => now(),
                'verified_at' => now(),
                'failure_reason' => null,
            ]);

            return $locked->fresh();
        });
    }

    public function markOutcome(NfcPayment $payment, GatewayResult $result): NfcPayment
    {
        return DB::transaction(function () use ($payment, $result) {
            /** @var NfcPayment $locked */
            $locked = NfcPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === NfcPayment::STATUS_SUCCESS) {
                return $locked;
            }

            if ($result->success) {
                $locked->update([
                    'status' => NfcPayment::STATUS_SUCCESS,
                    'ref_id' => $result->gatewayTransactionId,
                    'tracking_code' => $result->gatewayTransactionId,
                    'verify_response' => $result->raw,
                    'paid_at' => now(),
                    'verified_at' => now(),
                    'failure_reason' => null,
                ]);

                return $locked->fresh();
            }

            if ($this->isTransient($result)) {
                $locked->update([
                    'status' => NfcPayment::STATUS_GATEWAY_ERROR,
                    'failure_reason' => $result->message,
                    'verify_response' => $result->raw,
                ]);

                return $locked->fresh();
            }

            $locked->update([
                'status' => $result->cancelled ? NfcPayment::STATUS_CANCELLED : NfcPayment::STATUS_FAILED,
                'failure_reason' => $result->message,
                'verify_response' => $result->raw,
            ]);

            return $locked->fresh();
        });
    }

    public function recheck(NfcPayment $payment): NfcPayment
    {
        if ($payment->status === NfcPayment::STATUS_SUCCESS) {
            return $payment;
        }

        $payload = [
            'Status' => 'OK',
            'Authority' => $payment->gateway_transaction_id,
            'reference' => $payment->transaction_reference,
        ];

        try {
            $result = $this->gateways->forPayment($payment)->verifyPayment($payment, $payload);
        } catch (\Throwable $e) {
            Log::warning('nfc payment recheck failed', [
                'payment' => $payment->transaction_reference,
                'error' => $e->getMessage(),
            ]);
            $payment->update([
                'status' => NfcPayment::STATUS_GATEWAY_ERROR,
                'failure_reason' => 'خطا در ارتباط با درگاه پرداخت.',
            ]);

            return $payment->fresh();
        }

        $updated = $this->markOutcome($payment, $result);
        if ($updated->status === NfcPayment::STATUS_SUCCESS) {
            $this->notifications->queueForPayment($updated);
        }

        return $updated;
    }

    public function isTransient(GatewayResult $result): bool
    {
        $message = (string) $result->message;

        return str_contains($message, 'ارتباط')
            || str_contains($message, 'timeout')
            || str_contains($message, 'timed out');
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function resolveAmount(array $settings, mixed $requested): int
    {
        $mode = (string) ($settings['amount_mode'] ?? 'custom');
        $min = (int) ($settings['min_amount'] ?? 10000);
        $max = (int) ($settings['max_amount'] ?? 500000000);

        $amount = match ($mode) {
            'fixed', 'admin' => (int) ($settings['fixed_amount'] ?? $settings['default_amount'] ?? 0),
            'suggested' => (int) $this->digits($requested),
            default => (int) $this->digits($requested),
        };

        if ($mode === 'suggested') {
            $allowed = array_map('intval', $settings['suggested_amounts'] ?? []);
            if ($allowed !== [] && ! in_array($amount, $allowed, true)) {
                throw ValidationException::withMessages(['amount' => 'مبلغ انتخاب‌شده معتبر نیست.']);
            }
        }

        if ($amount < $min || $amount > $max || $amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'مبلغ پرداخت خارج از محدوده مجاز است.']);
        }

        return $amount;
    }

    private function digits(mixed $value): string
    {
        $normalized = str_replace([',', '،', ' '], '', (string) $value);
        $normalized = strtr($normalized, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']);

        return preg_replace('/\D+/', '', $normalized) ?: '0';
    }

    private function validMobile(?string $mobile): bool
    {
        return is_string($mobile) && preg_match('/^09\d{9}$/', $mobile) === 1;
    }
}

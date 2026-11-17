<?php

namespace App\Services\Payment\Gateways;

use App\Models\Payment;
use App\Services\Payment\GatewayResult;
use App\Services\Payment\PaymentGatewayInterface;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * A self-hosted mock bank page so the full checkout → callback → verify flow
 * is testable without real gateway credentials. The sandbox signs its own
 * callback payloads with PAYMENT_SANDBOX_SECRET; signatures are part of the
 * simulation of a bank server-to-server call — production traffic must never
 * reach this adapter.
 */
class SandboxGateway implements PaymentGatewayInterface
{
    public function createPaymentRequest(Payment $payment): array
    {
        $url = Route::has('payment.sandbox.form')
            ? route('payment.sandbox.form', ['reference' => $payment->transaction_reference])
            : '';

        return ['redirect_url' => $url, 'method' => 'GET', 'fields' => []];
    }

    /**
     * Verifies the sandbox callback: the payload must carry a valid HMAC
     * signature over reference + result, and the reference must match.
     */
    public function verifyPayment(Payment $payment, array $callbackData): GatewayResult
    {
        $reference = (string) ($callbackData['reference'] ?? '');
        $result = (string) ($callbackData['result'] ?? 'failed');

        if ($reference !== $payment->transaction_reference) {
            return GatewayResult::failed('شناسه تراکنش با پرداخت جاری مطابقت ندارد.', $callbackData);
        }

        if (! $this->signatureIsValid($reference, $result, (string) ($callbackData['signature'] ?? ''))) {
            return GatewayResult::failed('امضای درگاه معتبر نیست.', $callbackData);
        }

        if ($result === 'success') {
            return GatewayResult::success(
                'SBX-'.strtoupper(Str::random(14)),
                'پرداخت آزمایشی با موفقیت تأیید شد.',
                $callbackData
            );
        }

        if ($result === 'cancelled') {
            return GatewayResult::cancelled('پرداخت آزمایشی لغو شد.', $callbackData);
        }

        return GatewayResult::failed(
            (string) ($callbackData['message'] ?? 'پرداخت آزمایشی ناموفق بود.'),
            $callbackData
        );
    }

    public function signatureIsValid(string $reference, string $result, string $signature): bool
    {
        return $signature !== ''
            && hash_equals($this->sign($reference, $result), $signature);
    }

    public function sign(string $reference, string $result): string
    {
        return hash_hmac('sha256', $reference.'|'.$result, (string) config('payment.sandbox.secret'));
    }
}

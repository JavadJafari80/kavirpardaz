<?php

namespace App\Services\Payment\Gateways;

use App\Contracts\GatewayPayable;
use App\Services\Payment\GatewayAmount;
use App\Services\Payment\GatewayResult;
use App\Services\Payment\PaymentGatewayInterface;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class SandboxGateway implements PaymentGatewayInterface
{
    public function createPaymentRequest(GatewayPayable $payment, ?string $returnUrl = null): array
    {
        app(GatewayAmount::class)->prepare($payment);

        $url = Route::has('payment.sandbox.form')
            ? route('payment.sandbox.form', ['reference' => $payment->gatewayTransactionReference()])
            : '';

        return ['redirect_url' => $url, 'method' => 'GET', 'fields' => []];
    }

    public function verifyPayment(GatewayPayable $payment, array $callbackData): GatewayResult
    {
        $reference = (string) ($callbackData['reference'] ?? '');
        $result = (string) ($callbackData['result'] ?? 'failed');

        if ($reference !== $payment->gatewayTransactionReference()) {
            return GatewayResult::failed('شناسه تراکنش با پرداخت جاری مطابقت ندارد.', $callbackData);
        }

        if (! $this->signatureIsValid($reference, $result, (string) ($callbackData['signature'] ?? ''))) {
            return GatewayResult::failed('امضای درگاه معتبر نیست.', $callbackData);
        }

        if (array_key_exists('amount', $callbackData)
            && ! app(GatewayAmount::class)->matchesBankAmount($payment, $callbackData['amount'])) {
            return GatewayResult::failed('مبلغ تأییدشده بانک با مبلغ درخواست پرداخت مطابقت ندارد.', $callbackData);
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

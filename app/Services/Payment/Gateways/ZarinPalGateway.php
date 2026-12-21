<?php

namespace App\Services\Payment\Gateways;

use App\Contracts\GatewayPayable;
use App\Services\Payment\GatewayAmount;
use App\Services\Payment\GatewayResult;
use App\Services\Payment\PaymentGatewayInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ZarinPalGateway implements PaymentGatewayInterface
{
    public function createPaymentRequest(GatewayPayable $payment, ?string $returnUrl = null): array
    {
        $merchantId = $this->merchantId();
        if ($merchantId === '') {
            throw new RuntimeException('مرچنت‌آیدی زرین‌پال پیکربندی نشده است.');
        }

        $returnUrl = $returnUrl ?: route('payment.return', ['payment' => $payment->gatewayReturnKey()]);
        $amount = app(GatewayAmount::class)->prepare($payment);
        $description = 'پرداخت سفارش '.$payment->gatewayTransactionReference();

        $payload = [
            'merchant_id' => $merchantId,
            'amount' => $amount,
            'callback_url' => $returnUrl,
            'description' => $description,
            'metadata' => [
                'order_id' => $payment->gatewayTransactionReference(),
            ],
        ];

        // Bank gateways receive rial. Section currency is converted before this request.
        $payload['currency'] = 'IRR';

        $response = Http::timeout((int) config('payment.timeout', 30))
            ->acceptJson()
            ->asJson()
            ->post($this->endpoint('request'), $payload);

        $body = $response->json() ?? [];
        $data = is_array($body['data'] ?? null) ? $body['data'] : [];
        $code = (int) ($data['code'] ?? 0);
        $authority = (string) ($data['authority'] ?? '');

        if (! $response->successful() || $code !== 100 || $authority === '') {
            $errors = $body['errors'] ?? null;
            $message = is_array($errors)
                ? (string) ($errors['message'] ?? json_encode($errors, JSON_UNESCAPED_UNICODE))
                : (string) ($data['message'] ?? 'درخواست پرداخت زرین‌پال ناموفق بود.');

            Log::warning('zarinpal request failed', [
                'reference' => $payment->gatewayTransactionReference(),
                'status' => $response->status(),
                'body' => $body,
            ]);

            throw new RuntimeException($message);
        }

        $this->persistAuthority($payment, $authority);

        return [
            'redirect_url' => $this->startPayUrl($authority),
            'method' => 'GET',
            'fields' => [],
        ];
    }

    public function verifyPayment(GatewayPayable $payment, array $callbackData): GatewayResult
    {
        $status = strtoupper((string) ($callbackData['Status'] ?? $callbackData['status'] ?? ''));
        $authority = (string) ($callbackData['Authority'] ?? $callbackData['authority'] ?? '');

        if ($status !== '' && $status !== 'OK') {
            return GatewayResult::cancelled('پرداخت توسط کاربر لغو شد یا ناموفق بود.', $callbackData);
        }

        if ($authority === '') {
            return GatewayResult::failed('شناسه Authority از زرین‌پال دریافت نشد.', $callbackData);
        }

        $storedAuthority = method_exists($payment, 'getAttribute')
            ? (string) ($payment->getAttribute('gateway_transaction_id') ?? '')
            : '';

        if ($storedAuthority !== '' && ! hash_equals($storedAuthority, $authority)) {
            return GatewayResult::failed('Authority با تراکنش جاری مطابقت ندارد.', $callbackData);
        }

        $merchantId = $this->merchantId();
        if ($merchantId === '') {
            return GatewayResult::failed('مرچنت‌آیدی زرین‌پال پیکربندی نشده است.', $callbackData);
        }

        $expectedAmount = app(GatewayAmount::class)->amountForGateway($payment);

        $payload = [
            'merchant_id' => $merchantId,
            'amount' => $expectedAmount,
            'authority' => $authority,
        ];

        try {
            $response = Http::timeout((int) config('payment.timeout', 30))
                ->acceptJson()
                ->asJson()
                ->post($this->endpoint('verify'), $payload);
        } catch (\Throwable $e) {
            Log::error('zarinpal verify request exception', [
                'reference' => $payment->gatewayTransactionReference(),
                'error' => $e->getMessage(),
            ]);

            return GatewayResult::failed('خطا در ارتباط با زرین‌پال برای تأیید پرداخت.', $callbackData);
        }

        $body = $response->json() ?? [];
        $data = is_array($body['data'] ?? null) ? $body['data'] : [];
        $code = (int) ($data['code'] ?? 0);
        $raw = array_merge($callbackData, ['verify' => $body]);

        // 100 = verified, 101 = already verified (idempotent success)
        if ($response->successful() && in_array($code, [100, 101], true)) {
            if (array_key_exists('amount', $data) && ! app(GatewayAmount::class)->matchesBankAmount($payment, $data['amount'])) {
                return GatewayResult::failed('مبلغ تأییدشده بانک با مبلغ درخواست پرداخت مطابقت ندارد.', $raw);
            }

            $refId = (string) ($data['ref_id'] ?? $authority);

            return GatewayResult::success(
                $refId,
                (string) ($data['message'] ?? 'پرداخت با موفقیت تأیید شد.'),
                $raw
            );
        }

        $errors = $body['errors'] ?? null;
        $message = is_array($errors)
            ? (string) ($errors['message'] ?? 'تأیید پرداخت زرین‌پال ناموفق بود.')
            : (string) ($data['message'] ?? 'تأیید پرداخت زرین‌پال ناموفق بود.');

        return GatewayResult::failed($message, $raw);
    }

    private function merchantId(): string
    {
        return trim((string) config('payment.zarinpal.merchant_id', ''));
    }

    private function isSandbox(): bool
    {
        return (bool) config('payment.zarinpal.sandbox', true);
    }

    private function endpoint(string $action): string
    {
        $base = $this->isSandbox()
            ? (string) config('payment.zarinpal.sandbox_api_url')
            : (string) config('payment.zarinpal.api_url');

        return rtrim($base, '/').'/'.$action.'.json';
    }

    private function startPayUrl(string $authority): string
    {
        $base = $this->isSandbox()
            ? (string) config('payment.zarinpal.sandbox_start_pay_url')
            : (string) config('payment.zarinpal.start_pay_url');

        return rtrim($base, '/').'/'.$authority;
    }

    private function persistAuthority(GatewayPayable $payment, string $authority): void
    {
        if (! method_exists($payment, 'update')) {
            return;
        }

        try {
            $payment->update(['gateway_transaction_id' => $authority]);
        } catch (\Throwable $e) {
            Log::warning('could not persist zarinpal authority', [
                'reference' => $payment->gatewayTransactionReference(),
                'error' => $e->getMessage(),
            ]);
        }
    }
}

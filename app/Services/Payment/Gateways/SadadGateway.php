<?php

namespace App\Services\Payment\Gateways;

use App\Contracts\GatewayPayable;
use App\Services\Payment\GatewayResult;
use App\Services\Payment\PaymentGatewayInterface;
use Sadad\Sadad as SadadClient;

class SadadGateway implements PaymentGatewayInterface
{
    public function createPaymentRequest(GatewayPayable $payment, ?string $returnUrl = null): array
    {
        $returnUrl = $returnUrl ?: route('payment.return', ['payment' => $payment->gatewayReturnKey()]);
        $amountInRial = (int) round((float) $payment->gatewayAmount());

        /** @var SadadClient $client */
        $client = app(SadadClient::class);

        return ['redirect_url' => $client->initPayment(
            $amountInRial,
            $payment->gatewayTransactionReference(),
            $returnUrl,
            (string) config('payment.sadad.identity')
        )->getTargetUrl(), 'method' => 'GET', 'fields' => []];
    }

    public function verifyPayment(GatewayPayable $payment, array $callbackData): GatewayResult
    {
        $token = (string) ($callbackData['Token'] ?? $callbackData['token'] ?? '');

        if ($token === '') {
            return GatewayResult::failed('توکن درگاه بازگشت داده نشد.', $callbackData);
        }

        $payload = [
            'Token' => $token,
            'SignData' => $this->signData($token),
        ];

        $response = SadadClient::callAPI((string) config('payment.sadad.verify_url'), $payload);

        $raw = is_array($response) ? $response : (array) $response;
        $resCode = (string) ($raw['ResCode'] ?? '-1');
        $amountInRial = (int) round((float) $payment->gatewayAmount());

        if ($resCode === '0'
            && isset($raw['Amount'])
            && (int) $raw['Amount'] === $amountInRial) {
            return GatewayResult::success(
                (string) ($raw['SystemTraceNo'] ?? $raw['RetrievalReferenceNumber'] ?? $token),
                'پرداخت با موفقیت تأیید شد.',
                $raw
            );
        }

        if (in_array($resCode, ['3', '-1', '-138'], true)) {
            return GatewayResult::cancelled('پرداخت توسط کاربر لغو شد یا نیمه‌کاره ماند.', $raw);
        }

        return GatewayResult::failed(
            (string) ($raw['Description'] ?? 'تأیید پرداخت ناموفق بود.'),
            $raw
        );
    }

    private function signData(string $token): string
    {
        $key = hex2bin((string) config('payment.sadad.key'));

        return base64_encode(openssl_encrypt($token, 'DES-EDE3', $key, OPENSSL_RAW_DATA));
    }
}

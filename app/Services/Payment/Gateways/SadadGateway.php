<?php

namespace App\Services\Payment\Gateways;

use App\Models\Payment;
use App\Services\Payment\GatewayResult;
use App\Services\Payment\PaymentGatewayInterface;
use Sadad\Sadad as SadadClient;

/**
 * Sadad (سداد) adapter. The payment request reuses the existing package
 * client; credentials come exclusively from the environment via
 * config/payment.php (SADAD_* variables). The verify step follows the Sadad
 * "Advice" API — the final confirmation always requires ResCode 0 from that
 * server-to-server call, never the returning user's query string.
 *
 * NOTE: enabling this adapter requires real SADAD_* credentials in the
 * environment; without them the request step cannot be exercised (see the
 * mission report).
 */
class SadadGateway implements PaymentGatewayInterface
{
    public function createPaymentRequest(Payment $payment): array
    {
        $order = $payment->order;
        $returnUrl = route('payment.return', ['payment' => $payment->id]);
        $amountInRial = (int) round((float) $payment->amount);

        /** @var SadadClient $client */
        $client = app(SadadClient::class);

        // The package redirects to the bank VPG page for a successful token.
        return ['redirect_url' => $client->initPayment(
            $amountInRial,
            $payment->transaction_reference,
            $returnUrl,
            (string) config('payment.sadad.identity')
        )->getTargetUrl(), 'method' => 'GET', 'fields' => []];
    }

    /**
     * Authoritative verification against the Sadad Advice API.
     *
     * The returning user only carries a Token; the paid state is decided
     * exclusively by the Advice response (ResCode 0 + amount match).
     */
    public function verifyPayment(Payment $payment, array $callbackData): GatewayResult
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
        $amountInRial = (int) round((float) $payment->amount);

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
            (string) ($raw['Description'] ?? 'تأیید پرداخت از درگاه ناموفق بود.'),
            $raw
        );
    }

    /**
     * Signs the token for the Advice call (3DES/ECB/PKCS7 with the terminal key).
     */
    private function signData(string $token): string
    {
        return app(SadadClient::class)->encrypt_pkcs7(
            $token,
            (string) config('payment.sadad.transaction_key')
        );
    }
}

<?php

namespace App\Services\Sms\Providers;

use App\Services\Sms\SmsResult;
use App\Services\Sms\SmsSettings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsIrProvider
{
    public function send(string $mobile, string $message): SmsResult
    {
        $apiKey = SmsSettings::apiKey();
        $lineNumber = SmsSettings::lineNumber();

        if ($apiKey === '' || $lineNumber === '') {
            return SmsResult::failed('API Key یا شماره خط sms.ir پیکربندی نشده است.');
        }

        $mobile = $this->normalizeMobile($mobile);
        if ($mobile === null) {
            return SmsResult::failed('شماره موبایل معتبر نیست.');
        }

        $payload = [
            'lineNumber' => (int) $lineNumber,
            'messageText' => $message,
            'mobiles' => [$mobile],
            'sendDateTime' => null,
        ];

        try {
            $response = Http::timeout((int) config('sms.smsir.timeout', 20))
                ->withHeaders([
                    'x-api-key' => $apiKey,
                    'Accept' => 'application/json',
                ])
                ->asJson()
                ->post($this->url('/send/bulk'), $payload);
        } catch (\Throwable $e) {
            Log::error('sms.ir bulk send exception', ['error' => $e->getMessage(), 'mobile' => $mobile]);

            return SmsResult::failed('خطا در ارتباط با پنل sms.ir.');
        }

        return $this->interpret($response->json() ?? [], $response->status(), 'bulk');
    }

    /**
     * @param  array<int, array{name: string, value: string}>  $parameters
     */
    public function sendVerify(string $mobile, int $templateId, array $parameters): SmsResult
    {
        $apiKey = SmsSettings::apiKey();
        if ($apiKey === '') {
            return SmsResult::failed('API Key مربوط به sms.ir پیکربندی نشده است.');
        }

        $mobile = $this->normalizeMobile($mobile);
        if ($mobile === null) {
            return SmsResult::failed('شماره موبایل معتبر نیست.');
        }

        $payload = [
            'mobile' => $mobile,
            'templateId' => $templateId,
            'parameters' => array_values(array_map(
                fn (array $p) => [
                    'name' => (string) ($p['name'] ?? ''),
                    'value' => mb_substr((string) ($p['value'] ?? ''), 0, 25),
                ],
                $parameters
            )),
        ];

        try {
            $response = Http::timeout((int) config('sms.smsir.timeout', 20))
                ->withHeaders([
                    'x-api-key' => $apiKey,
                    'Accept' => 'application/json',
                ])
                ->asJson()
                ->post($this->url('/send/verify'), $payload);
        } catch (\Throwable $e) {
            Log::error('sms.ir verify send exception', ['error' => $e->getMessage(), 'mobile' => $mobile]);

            return SmsResult::failed('خطا در ارتباط با پنل sms.ir.');
        }

        return $this->interpret($response->json() ?? [], $response->status(), 'verify');
    }

    public function credit(): SmsResult
    {
        $apiKey = SmsSettings::apiKey();
        if ($apiKey === '') {
            return SmsResult::failed('API Key مربوط به sms.ir پیکربندی نشده است.');
        }

        try {
            $response = Http::timeout((int) config('sms.smsir.timeout', 20))
                ->withHeaders([
                    'x-api-key' => $apiKey,
                    'Accept' => 'application/json',
                ])
                ->get($this->url('/credit'));
        } catch (\Throwable $e) {
            return SmsResult::failed('خطا در دریافت اعتبار sms.ir: '.$e->getMessage());
        }

        $body = $response->json() ?? [];
        $status = (int) ($body['status'] ?? 0);

        if ($response->successful() && $status === 1) {
            $credit = $body['data'] ?? null;

            return SmsResult::success(
                null,
                is_scalar($credit) ? 'اعتبار: '.$credit : 'دریافت اعتبار موفق بود.',
                $body
            );
        }

        return SmsResult::failed((string) ($body['message'] ?? 'دریافت اعتبار ناموفق بود.'), $body);
    }

    private function url(string $path): string
    {
        return rtrim((string) config('sms.smsir.base_url', 'https://api.sms.ir/v1'), '/').$path;
    }

    private function interpret(array $body, int $httpStatus, string $mode): SmsResult
    {
        $status = (int) ($body['status'] ?? 0);
        $data = is_array($body['data'] ?? null) ? $body['data'] : [];

        if ($httpStatus >= 200 && $httpStatus < 300 && $status === 1) {
            $messageId = null;
            if (isset($data['messageId'])) {
                $messageId = (string) $data['messageId'];
            } elseif (isset($data['packId'])) {
                $messageId = (string) $data['packId'];
            } elseif (isset($data[0]['messageId'])) {
                $messageId = (string) $data[0]['messageId'];
            }

            return SmsResult::success(
                $messageId,
                (string) ($body['message'] ?? 'موفق'),
                $body
            );
        }

        Log::warning('sms.ir '.$mode.' failed', ['http' => $httpStatus, 'body' => $body]);

        return SmsResult::failed((string) ($body['message'] ?? 'ارسال پیامک ناموفق بود.'), $body);
    }

    private function normalizeMobile(string $mobile): ?string
    {
        $digits = preg_replace('/\D+/', '', $mobile) ?? '';

        if (str_starts_with($digits, '98') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        }

        if (str_starts_with($digits, '9') && strlen($digits) === 10) {
            $digits = '0'.$digits;
        }

        if (! preg_match('/^09\d{9}$/', $digits)) {
            return null;
        }

        return $digits;
    }
}

<?php

namespace App\Services\Sms;

use App\Services\Sms\Providers\SmsIrProvider;
use Illuminate\Support\Facades\Log;

/**
 * Application-facing SMS gateway. Provider is selected from site settings / config.
 */
class SmsSender
{
    public function __construct(private SmsIrProvider $smsir) {}

    public function send(string $mobile, string $message): SmsResult
    {
        if (! SmsSettings::isEnabled()) {
            return SmsResult::failed('ارسال پیامک در تنظیمات سایت غیرفعال است.');
        }

        $message = trim($message);
        if ($message === '') {
            return SmsResult::failed('متن پیامک خالی است.');
        }

        return match (SmsSettings::provider()) {
            SmsSettings::PROVIDER_LOG => $this->sendLog($mobile, $message),
            SmsSettings::PROVIDER_SMSIR => $this->smsir->send($mobile, $message),
            default => SmsResult::failed('ارائه‌دهنده پیامکی پشتیبانی نمی‌شود.'),
        };
    }

    /**
     * @param  array<int, array{name: string, value: string}>  $parameters
     */
    public function sendVerify(string $mobile, int $templateId, array $parameters): SmsResult
    {
        if (! SmsSettings::isEnabled()) {
            return SmsResult::failed('ارسال پیامک در تنظیمات سایت غیرفعال است.');
        }

        if (SmsSettings::provider() === SmsSettings::PROVIDER_LOG) {
            Log::info('sms verify (log provider)', compact('mobile', 'templateId', 'parameters'));

            return SmsResult::success('LOG-VERIFY', 'پیامک تأیید در لاگ ثبت شد.');
        }

        return $this->smsir->sendVerify($mobile, $templateId, $parameters);
    }

    public function credit(): SmsResult
    {
        if (SmsSettings::provider() === SmsSettings::PROVIDER_LOG) {
            return SmsResult::success(null, 'ارائه‌دهنده لاگ — اعتبار واقعی ندارد.');
        }

        return $this->smsir->credit();
    }

    private function sendLog(string $mobile, string $message): SmsResult
    {
        Log::info('sms send (log provider)', [
            'mobile' => $mobile,
            'message' => $message,
        ]);

        return SmsResult::success('LOG-'.uniqid(), 'پیامک در لاگ ثبت شد (ارسال واقعی انجام نشد).');
    }
}

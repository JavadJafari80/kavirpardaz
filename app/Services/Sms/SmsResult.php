<?php

namespace App\Services\Sms;

class SmsResult
{
    public function __construct(
        public readonly bool $success,
        public readonly ?string $messageId = null,
        public readonly ?string $message = null,
        public readonly array $raw = [],
    ) {}

    public static function success(?string $messageId = null, ?string $message = null, array $raw = []): self
    {
        return new self(true, $messageId, $message ?? 'پیامک با موفقیت ارسال شد.', $raw);
    }

    public static function failed(?string $message = null, array $raw = []): self
    {
        return new self(false, null, $message ?? 'ارسال پیامک ناموفق بود.', $raw);
    }
}

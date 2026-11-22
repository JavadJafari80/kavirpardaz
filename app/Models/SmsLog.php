<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsLog extends Model
{
    public const STATUS_QUEUED = 'queued';

    public const STATUS_SENT = 'sent';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    /** @var list<string> */
    public const SENSITIVE_VARS = ['CODE', 'OTP', 'PASSWORD', 'TOKEN', 'VERIFICATIONCODE'];

    protected $fillable = [
        'mobile',
        'event_key',
        'sms_pattern_id',
        'smsir_template_id',
        'variables',
        'status',
        'provider',
        'provider_message_id',
        'error_code',
        'error_message',
        'attempts',
        'requested_at',
        'sent_at',
        'delivered_at',
    ];

    protected $casts = [
        'variables' => 'array',
        'requested_at' => 'datetime',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'smsir_template_id' => 'integer',
        'attempts' => 'integer',
    ];

    public function pattern(): BelongsTo
    {
        return $this->belongsTo(SmsPattern::class, 'sms_pattern_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_QUEUED => 'در صف',
            self::STATUS_SENT => 'ارسال‌شده',
            self::STATUS_DELIVERED => 'تحویل‌شده',
            self::STATUS_FAILED => 'ناموفق',
            self::STATUS_SKIPPED => 'ردشده / مسدود',
            default => (string) $this->status,
        };
    }

    /**
     * @param  array<string, scalar|null>  $variables
     * @return array<string, string>
     */
    public static function redactVariables(array $variables): array
    {
        $out = [];
        foreach ($variables as $key => $value) {
            $name = strtoupper((string) $key);
            if (in_array($name, self::SENSITIVE_VARS, true)) {
                $out[(string) $key] = '***';
            } else {
                $out[(string) $key] = mb_substr(trim((string) ($value ?? '')), 0, 200);
            }
        }

        return $out;
    }

    public function maskedMobile(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->mobile) ?? '';
        if (strlen($digits) < 7) {
            return '***';
        }

        return substr($digits, 0, 4).'***'.substr($digits, -2);
    }
}

<?php

namespace App\Services\Sms;

use App\Models\SmsLog;
use App\Models\SmsPattern;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Central SMS send path: resolve pattern by event_key → verify (SMS.ir) or bulk.
 */
class SmsPatternDispatcher
{
    public function __construct(private SmsSender $sender) {}

    /**
     * @param  array<string, scalar|null>  $variables  keyed by pattern parameter name (e.g. CODE)
     * @param  array{dedupe_key?: string, dedupe_seconds?: int}  $options
     */
    public function send(string $eventKey, string $mobile, array $variables = [], array $options = []): SmsResult
    {
        $pattern = SmsPattern::query()
            ->forEvent($eventKey)
            ->where('is_default_for_event', true)
            ->first();

        if (! $pattern) {
            Log::warning('sms pattern missing', ['event' => $eventKey]);

            return $this->finishLog(
                $this->startLog($eventKey, $mobile, null, $variables),
                SmsResult::failed('پترن پیامکی برای این رویداد تعریف نشده است.'),
                SmsLog::STATUS_SKIPPED
            );
        }

        $log = $this->startLog($eventKey, $mobile, $pattern, $variables);

        if (! $pattern->is_active) {
            Log::info('sms pattern inactive — skipped', ['event' => $eventKey, 'slug' => $pattern->slug]);

            return $this->finishLog(
                $log,
                SmsResult::failed('پترن پیامکی این رویداد غیرفعال است.'),
                SmsLog::STATUS_SKIPPED
            );
        }

        if ($pattern->delivery_mode === SmsPattern::MODE_VERIFY
            && $pattern->approval_status !== SmsPattern::APPROVAL_APPROVED) {
            Log::warning('sms pattern not approved — blocked', [
                'event' => $eventKey,
                'approval' => $pattern->approval_status,
            ]);

            return $this->finishLog(
                $log,
                SmsResult::failed('پترن پیامکی هنوز در SMS.ir تأیید نشده و ارسال مسدود است.'),
                SmsLog::STATUS_SKIPPED
            );
        }

        if ($pattern->delivery_mode === SmsPattern::MODE_VERIFY && ! filled($pattern->smsir_template_id)) {
            return $this->finishLog(
                $log,
                SmsResult::failed('کد قالب SMS.ir برای این پترن تنظیم نشده است.'),
                SmsLog::STATUS_SKIPPED
            );
        }

        $missing = $this->missingVariables($pattern, $variables);
        if ($missing !== []) {
            Log::warning('sms pattern variables incomplete', [
                'event' => $eventKey,
                'missing' => $missing,
            ]);

            return $this->finishLog(
                $log,
                SmsResult::failed('متغیرهای پترن ناقص است: '.implode(', ', $missing)),
                SmsLog::STATUS_FAILED
            );
        }

        $dedupeKey = (string) ($options['dedupe_key'] ?? '');
        if ($dedupeKey !== '') {
            $seconds = max(1, (int) ($options['dedupe_seconds'] ?? 5));
            $cacheKey = 'sms_dedupe:'.$eventKey.':'.$dedupeKey;
            if (! Cache::add($cacheKey, 1, $seconds)) {
                Log::info('sms duplicate send suppressed', ['event' => $eventKey]);

                return $this->finishLog(
                    $log,
                    SmsResult::failed('ارسال تکراری پیامک در بازه کوتاه سرکوب شد.'),
                    SmsLog::STATUS_SKIPPED
                );
            }
        }

        $normalized = $this->normalizeValues($variables);

        if ($pattern->usesVerify()) {
            $params = [];
            foreach ($pattern->variableNames() as $name) {
                $params[] = [
                    'name' => $name,
                    'value' => (string) ($this->valueFor($normalized, $name) ?? ''),
                ];
            }

            $result = $this->sender->sendVerify($mobile, (int) $pattern->smsir_template_id, $params);

            return $this->finishLog(
                $log,
                $result,
                $result->success ? SmsLog::STATUS_SENT : SmsLog::STATUS_FAILED
            );
        }

        if ($pattern->delivery_mode === SmsPattern::MODE_BULK) {
            $body = $this->renderSample((string) $pattern->sample_text, $normalized);
            if (trim($body) === '') {
                return $this->finishLog(
                    $log,
                    SmsResult::failed('متن نمونه پترن خالی است.'),
                    SmsLog::STATUS_FAILED
                );
            }

            $result = $this->sender->send($mobile, $body);

            return $this->finishLog(
                $log,
                $result,
                $result->success ? SmsLog::STATUS_SENT : SmsLog::STATUS_FAILED
            );
        }

        return $this->finishLog(
            $log,
            SmsResult::failed('حالت ارسال پترن پشتیبانی نمی‌شود یا پترن آماده ارسال نیست.'),
            SmsLog::STATUS_SKIPPED
        );
    }

    /**
     * @param  array<string, scalar|null>  $variables
     * @return list<string>
     */
    public function missingVariables(SmsPattern $pattern, array $variables): array
    {
        $missing = [];
        foreach ($pattern->variableNames() as $name) {
            $value = $this->valueFor($variables, $name);
            if ($value === null || trim((string) $value) === '') {
                $missing[] = $name;
            }
        }

        return $missing;
    }

    /**
     * @param  array<string, scalar|null>  $variables
     * @return array<string, string>
     */
    public function normalizeValues(array $variables): array
    {
        $out = [];
        foreach ($variables as $key => $value) {
            $out[(string) $key] = mb_substr(trim((string) ($value ?? '')), 0, 200);
        }

        return $out;
    }

    /**
     * Replace #NAME# and {NAME} placeholders in sample text.
     *
     * @param  array<string, string>  $variables
     */
    public function renderSample(string $sample, array $variables): string
    {
        $text = $sample;
        foreach ($variables as $name => $value) {
            $key = (string) $name;
            $text = str_replace(
                [
                    '{'.$key.'}',
                    '#'.$key.'#',
                    '{'.strtoupper($key).'}',
                    '#'.strtoupper($key).'#',
                ],
                $value,
                $text
            );
        }

        return $text;
    }

    public function findByEvent(string $eventKey): ?SmsPattern
    {
        return SmsPattern::query()->forEvent($eventKey)->where('is_default_for_event', true)->first();
    }

    /**
     * @param  array<string, scalar|null>  $variables
     */
    private function valueFor(array $variables, string $name): mixed
    {
        if (array_key_exists($name, $variables)) {
            return $variables[$name];
        }

        $upper = strtoupper($name);
        foreach ($variables as $key => $value) {
            if (strtoupper((string) $key) === $upper) {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param  array<string, scalar|null>  $variables
     */
    private function startLog(string $eventKey, string $mobile, ?SmsPattern $pattern, array $variables): ?SmsLog
    {
        if (! Schema::hasTable('sms_logs')) {
            return null;
        }

        try {
            return SmsLog::query()->create([
                'mobile' => $mobile,
                'event_key' => $eventKey,
                'sms_pattern_id' => $pattern?->id,
                'smsir_template_id' => $pattern?->smsir_template_id,
                'variables' => SmsLog::redactVariables($variables),
                'status' => SmsLog::STATUS_QUEUED,
                'provider' => SmsSettings::provider(),
                'attempts' => 1,
                'requested_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('sms log create failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    private function finishLog(?SmsLog $log, SmsResult $result, string $status): SmsResult
    {
        if ($log) {
            try {
                $errorCode = null;
                if (! $result->success && is_array($result->raw)) {
                    $errorCode = isset($result->raw['status'])
                        ? (string) $result->raw['status']
                        : (isset($result->raw['errorCode']) ? (string) $result->raw['errorCode'] : null);
                }

                $log->update([
                    'status' => $status,
                    'provider_message_id' => $result->messageId,
                    'error_code' => $errorCode,
                    'error_message' => $result->success ? null : $result->message,
                    'sent_at' => $status === SmsLog::STATUS_SENT ? now() : $log->sent_at,
                    // delivered is distinct — only set when provider reports delivery (not on send).
                    'delivered_at' => $status === SmsLog::STATUS_DELIVERED ? now() : $log->delivered_at,
                ]);
            } catch (\Throwable $e) {
                Log::warning('sms log update failed', ['error' => $e->getMessage()]);
            }
        }

        return $result;
    }
}

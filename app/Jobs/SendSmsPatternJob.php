<?php

namespace App\Jobs;

use App\Services\Sms\SmsPatternDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendSmsPatternJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120, 300];

    /**
     * @param  array<string, scalar|null>  $variables
     * @param  array{dedupe_key?: string, dedupe_seconds?: int}  $options
     */
    public function __construct(
        public string $eventKey,
        public string $mobile,
        public array $variables = [],
        public array $options = [],
    ) {}

    public function handle(SmsPatternDispatcher $dispatcher): void
    {
        $result = $dispatcher->send($this->eventKey, $this->mobile, $this->variables, $this->options);

        if (! $result->success) {
            Log::warning('queued sms pattern send failed', [
                'event' => $this->eventKey,
                'mobile' => substr($this->mobile, 0, 4).'***',
                'message' => $result->message,
                'attempt' => $this->attempts(),
            ]);

            // Retry only on provider/transport failures — not on config/approval skips.
            $skipRetry = str_contains((string) $result->message, 'تأیید نشده')
                || str_contains((string) $result->message, 'غیرفعال')
                || str_contains((string) $result->message, 'تعریف نشده')
                || str_contains((string) $result->message, 'تکراری')
                || str_contains((string) $result->message, 'متغیرهای پترن')
                || str_contains((string) $result->message, 'کد قالب')
                || str_contains((string) $result->message, 'غیرفعال است');

            if ($skipRetry) {
                return;
            }

            throw new \RuntimeException((string) ($result->message ?? 'ارسال پیامک ناموفق بود.'));
        }
    }
}

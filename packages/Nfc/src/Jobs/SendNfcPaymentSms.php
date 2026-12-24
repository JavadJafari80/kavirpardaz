<?php

namespace Packages\Nfc\Jobs;

use App\Services\Sms\SmsPatternDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Packages\Nfc\Models\NfcNotification;
use Packages\Nfc\Services\NfcNotificationService;

class SendNfcPaymentSms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public int $notificationId,
        public bool $manual = false,
    ) {}

    public function handle(SmsPatternDispatcher $dispatcher, NfcNotificationService $notifications): void
    {
        $notification = NfcNotification::query()->with('payment.card')->find($this->notificationId);
        if (! $notification || ! $notification->payment) {
            return;
        }

        if (! $this->manual && $notification->status === NfcNotification::STATUS_SENT) {
            return;
        }

        if ($notification->payment->status !== 'success') {
            return;
        }

        $notification->increment('attempts');

        $result = $dispatcher->send(
            $notification->event_key,
            $notification->mobile,
            $notifications->variables($notification->payment),
            [
                'dedupe_key' => 'nfc-'.$notification->nfc_payment_id.'-'.$notification->recipient_type.($this->manual ? '-manual-'.$notification->attempts : ''),
                'dedupe_seconds' => $this->manual ? 5 : 180,
            ]
        );

        $status = $result->success ? NfcNotification::STATUS_SENT : NfcNotification::STATUS_FAILED;
        $notification->update([
            'status' => $status,
            'last_error' => $result->success ? null : $result->message,
            'sent_at' => $result->success ? now() : $notification->sent_at,
        ]);

        $notification->payment->update([
            $notification->recipient_type.'_sms_status' => $status,
        ]);

        if (! $result->success) {
            $skipRetry = str_contains((string) $result->message, 'تأیید نشده')
                || str_contains((string) $result->message, 'غیرفعال')
                || str_contains((string) $result->message, 'تعریف نشده')
                || str_contains((string) $result->message, 'تکراری')
                || str_contains((string) $result->message, 'متغیرهای پترن')
                || str_contains((string) $result->message, 'کد قالب');

            if (! $skipRetry) {
                throw new \RuntimeException((string) ($result->message ?? 'ارسال پیامک ناموفق بود.'));
            }
        }
    }
}

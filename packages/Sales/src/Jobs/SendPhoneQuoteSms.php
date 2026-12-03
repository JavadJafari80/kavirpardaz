<?php

namespace Packages\Sales\Jobs;

use Packages\Settings\Helpers\SettingsHelper;
use Packages\Sales\Models\Quote;
use Packages\Sales\Services\PhoneQuotes\PhoneQuoteService;
use App\Services\Sms\SmsPatternDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendPhoneQuoteSms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public const EVENT_KEY = 'software.phone_quote_issued';

    public function __construct(
        public int $quoteId,
        public string $plainToken,
    ) {}

    public function handle(PhoneQuoteService $phoneQuotes, SmsPatternDispatcher $sms): void
    {
        $quote = Quote::query()->find($this->quoteId);
        if (! $quote || ! $quote->isPhoneSupport()) {
            return;
        }

        $result = $sms->send(
            self::EVENT_KEY,
            (string) $quote->customer_phone,
            [
                'NAME' => (string) SettingsHelper::get('site_title', 'کویر پرداز ارگ'),
                'ORDER_NUMBER' => (string) $quote->quote_number,
                'AMOUNT' => number_format((float) $quote->total_amount),
                // SMS.ir requires fixed domain; only the path is variable (#URL#).
                'URL' => $phoneQuotes->publicPath($this->plainToken),
            ],
            ['dedupe_key' => 'quote:'.$quote->id.':'.md5($this->plainToken), 'dedupe_seconds' => 60]
        );

        $quote->increment('sms_attempts');

        if ($result->success) {
            $quote->update([
                'sms_status' => Quote::SMS_SENT,
                'sms_sent_at' => now(),
                'sms_last_error' => null,
            ]);
            $phoneQuotes->recordEvent($quote, 'sms_sent', 'پیامک با موفقیت ارسال شد', [
                'message_id' => $result->messageId,
                'mobile' => $quote->customer_phone,
            ]);

            return;
        }

        $quote->update([
            'sms_status' => Quote::SMS_FAILED,
            'sms_last_error' => $result->message,
        ]);
        $phoneQuotes->recordEvent($quote, 'sms_failed', $result->message, [
            'mobile' => $quote->customer_phone,
        ]);
    }
}

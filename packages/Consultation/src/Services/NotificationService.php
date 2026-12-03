<?php

namespace Packages\Consultation\Services;

use Packages\Consultation\Contracts\ConsultationNotificationChannel;
use Packages\Consultation\Exceptions\ConsultationNotificationSkipped;
use App\Helpers\FormatHelper;
use Packages\Consultation\Models\ConsultationNotificationLog;
use Packages\Consultation\Models\ConsultationReservation;
use Illuminate\Support\Facades\Log;

/**
 * سرویس اطلاع‌رسانی مشاوره — ارسال هرگز باعث شکست رزرو یا پرداخت نمی‌شود.
 */
class NotificationService
{
    /** @var array<string, ConsultationNotificationChannel> */
    private array $channels;

    public function __construct()
    {
        $this->channels = [
            'database' => new Channels\DatabaseNotificationChannel(),
            'sms' => new Channels\SmsNotificationChannel(),
        ];
    }

    /**
     * پیام فارسی هر رخداد — متن‌ها بعداً قالب پیامکی می‌شوند
     *
     * @return array{title: string, message: string, recipient: ?string, payload: array}
     */
    public function composeMessage(ConsultationReservation $reservation, string $event): array
    {
        $customer = $reservation->fullName();
        $when = FormatHelper::faDate($reservation->starts_at).' ساعت '.FormatHelper::faNum($reservation->starts_at->format('H:i'));
        $typeLabel = $reservation->meetingType?->title ?? '—';

        $map = [
            'reservation_created' => [
                'title' => 'رزرو جدید مشاوره',
                'customer_message' => 'رزرو شما با شماره '.$reservation->reservation_number.' ثبت شد و در انتظار پرداخت است.',
                'admin_message' => 'رزرو جدید مشاوره '.$reservation->reservation_number.' از سوی '.$customer.' برای '.$when.' ('.$typeLabel.') ثبت شد. مبلغ: '.FormatHelper::faMoney($reservation->amount_total),
            ],
            'payment_confirmed' => [
                'title' => 'پرداخت موفق جلسه مشاوره',
                'customer_message' => 'پرداخت جلسه '.$when.' با موفقیت انجام شد. جلسه شما قطعی شد.',
                'admin_message' => 'پرداخت رزرو '.$reservation->reservation_number.' ($customer) انجام و جلسه قطعی شد.',
            ],
            'reservation_confirmed' => [
                'title' => 'قطعی‌شدن جلسه مشاوره',
                'customer_message' => 'جلسه مشاوره شما برای '.$when.' قطعی شد.',
                'admin_message' => 'رزرو '.$reservation->reservation_number.' قطعی شد.',
            ],
            'session_completed' => [
                'title' => 'جلسه مشاوره برگزار شد',
                'customer_message' => 'جلسه مشاوره شما برگزار شد. از همراهی شما سپاسگزاریم.',
                'admin_message' => 'جلسه '.$reservation->reservation_number.' به عنوان برگزارشده ثبت شد.',
            ],
            'reminder_24h' => [
                'title' => 'یادآوری جلسه (۲۴ ساعت)',
                'customer_message' => 'یادآوری: جلسه مشاوره شما فردا '.$when.' برگزار می‌شود.',
                'admin_message' => 'یادآوری ۲۴ ساعته برای '.$reservation->reservation_number.' ارسال شد.',
            ],
            'reminder_1h' => [
                'title' => 'یادآوری جلسه (۱ ساعت)',
                'customer_message' => 'یادآوری: جلسه مشاوره شما یک ساعت دیگر ('.$when.') برگزار می‌شود.',
                'admin_message' => 'یادآوری یک‌ساعته برای '.$reservation->reservation_number.' ارسال شد.',
            ],
            'reservation_rescheduled' => [
                'title' => 'تغییر زمان جلسه',
                'customer_message' => 'زمان جلسه مشاوره شما به '.$when.' تغییر کرد.',
                'admin_message' => 'زمان رزرو '.$reservation->reservation_number.' تغییر کرد.',
            ],
            'reservation_cancelled' => [
                'title' => 'لغو جلسه مشاوره',
                'customer_message' => 'جلسه مشاوره شما برای '.$when.' لغو شد.',
                'admin_message' => 'رزرو '.$reservation->reservation_number.' لغو شد.',
            ],
            'admin_new_reservation' => [
                'title' => 'رزرو جدید مشاوره (مدیریتی)',
                'customer_message' => '',
                'admin_message' => 'رزرو جدید '.$customer.' — '.$when.' — '.$typeLabel,
            ],
        ];

        $entry = $map[$event] ?? [
            'title' => 'اطلاع‌رسانی مشاوره',
            'customer_message' => '',
            'admin_message' => 'رخداد '.$event.' برای '.$reservation->reservation_number,
        ];

        $payload = [
            'reservation_number' => $reservation->reservation_number,
            'starts_at' => $reservation->starts_at->format('Y-m-d H:i'),
            'amount' => $reservation->amount_total,
        ];

        return [
            'title' => $entry['title'],
            // اطلاع‌رسانی به مشتری متن پیام کوتاه مشتری است؛ به مدیر متن مدیریتی — Database channel تصمیم می‌گیرد
            'message' => $entry['customer_message'] !== '' ? $entry['customer_message'] : $entry['admin_message'],
            'admin_message' => $entry['admin_message'],
            'customer_message' => $entry['customer_message'],
            'recipient' => $reservation->mobile,
            'payload' => $payload,
        ];
    }

    /**
     * ارسال اعلان روی همه کانال‌ها — هر خطا فقط لاگ می‌شود
     */
    public function notify(ConsultationReservation $reservation, string $event): void
    {
        $message = $this->composeMessage($reservation, $event);

        foreach ($this->channels as $channel) {
            try {
                $sent = $channel->send($reservation, $event, $message);
                $this->log($reservation, $event, $channel->channelName(), $sent ? 'sent' : 'sent', $message);
            } catch (ConsultationNotificationSkipped $e) {
                $this->log($reservation, $event, $channel->channelName(), 'skipped', $message, $e->getMessage());
            } catch (\Throwable $e) {
                $this->log($reservation, $event, $channel->channelName(), 'failed', $message, $e->getMessage());
                Log::warning('consultation notification failed', [
                    'reservation' => $reservation->reservation_number,
                    'event' => $event,
                    'channel' => $channel->channelName(),
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    private function log(ConsultationReservation $reservation, string $event, string $channel, string $status, array $message, ?string $error = null): void
    {
        try {
            ConsultationNotificationLog::create([
                'reservation_id' => $reservation->id,
                'event' => $event,
                'channel' => $channel,
                'status' => $status,
                'recipient' => $message['recipient'] ?? null,
                'message' => $message['message'] ?? null,
                'payload' => $message['payload'] ?? null,
                'error' => $error,
            ]);
        } catch (\Throwable $e) {
            Log::warning('consultation notification log failed', ['error' => $e->getMessage()]);
        }
    }
}

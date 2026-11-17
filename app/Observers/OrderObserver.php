<?php

namespace App\Observers;

use App\Models\Order;
use App\Models\User;
use App\Services\Consultation\ConsultationReservationService;
use Illuminate\Support\Facades\Log;

/**
 * اتصال زیرساخت پرداخت موجود به ماژول مشاوره و پنل کاربری:
 * هر سفارشی که پرداختش موفق شود:
 *  ۱) رزرو مشاوره متصل قطعی می‌شود (Idempotent — کال‌بک تکراری رزرو تکراری نمی‌سازد)
 *  ۲) اعلان داخلی برای کاربر متصل به سفارش ثبت می‌شود
 */
class OrderObserver
{
    public function updated(Order $order): void
    {
        if ($order->payment_status !== Order::PAYMENT_PAID) {
            return;
        }

        if (! $order->wasChanged('payment_status')) {
            return;
        }

        try {
            app(ConsultationReservationService::class)->confirmByOrder($order);
        } catch (\Throwable $e) {
            Log::warning('consultation reservation confirmation after payment failed', [
                'order' => $order->order_number,
                'error' => $e->getMessage(),
            ]);
        }

        // پنل کاربری: اعلان پرداخت موفق برای کاربر متصل به سفارش
        if ($order->user_id) {
            try {
                $user = User::find($order->user_id);
                if ($user) {
                    app(\App\Services\Account\AccountService::class)->notifyUser(
                        $user,
                        'payment_confirmed',
                        'پرداخت سفارش تأیید شد',
                        'پرداخت سفارش '.$order->order_number.' با موفقیت تأیید شد.',
                        ['order_number' => $order->order_number]
                    );
                }
            } catch (\Throwable $e) {
                Log::warning('account payment notification failed', ['error' => $e->getMessage()]);
            }
        }
    }
}

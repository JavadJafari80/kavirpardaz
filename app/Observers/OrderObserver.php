<?php

namespace App\Observers;

use Packages\Sales\Models\Order;
use App\Models\User;
use Packages\Consultation\Services\ConsultationReservationService;
use Illuminate\Support\Facades\Log;

/**
 * اتصال زیرساخت پرداخت موجود به ماژول مشاوره و پنل کاربری.
 * فروشگاه سخت‌افزار مستقل (store_*) از این Observer استفاده نمی‌کند.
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

        if ($order->source === Order::SOURCE_CONSULTATION) {
            try {
                app(ConsultationReservationService::class)->confirmByOrder($order);
            } catch (\Throwable $e) {
                Log::warning('consultation reservation confirmation after payment failed', [
                    'order' => $order->order_number,
                    'error' => $e->getMessage(),
                ]);
            }
        }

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

<?php

namespace App\Services\Account;

use Packages\Consultation\Models\ConsultationReservation;
use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use App\Models\Payment;
use Packages\Sales\Models\Quote;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * مرکز مالکیت داده پنل کاربری — همه Queryها از همین اسکوپ می‌گذرند.
 *
 * اتصال امن:
 *  ۱) رکوردهایی که با احراز هویت ثبت شده‌اند (user_id) — صریح
 *  ۲) رکوردهای مهمان متصل به customer.mobile == user.phone — لینک شماره موبایل
 *     (نام یا سایر اطلاعات غیرقابل‌اعتماد هرگز ملاک نیست)
 *  ۳) سفارش مهمان فقط با «شماره سفارش + کد رهگیری» (non-guessable) به حساب متصل می‌شود
 *     و رزرو مهمان با «شماره رزرو» — همان کلیدهایی که مالک واقعی برای پیگیری دریافت کرده است.
 */
class AccountService
{
    /**
     * شناسه مشتریان متصل به کاربر بر اساس شماره موبایل ثبت‌شده
     *
     * @return array<int, int>
     */
    public function customerIdsFor(User $user): array
    {
        if (empty($user->phone)) {
            return [];
        }

        return Customer::query()
            ->where('mobile', $user->phone)
            ->pluck('id')
            ->all();
    }

    /**
     * Ensure a CRM customer row exists for the user (needed for orders.customer_id NOT NULL).
     */
    public function ensureCustomerFor(User $user): Customer
    {
        if (! empty($user->phone)) {
            $existing = Customer::query()->where('mobile', $user->phone)->first();
            if ($existing) {
                return $existing;
            }
        }

        return Customer::query()->create([
            'full_name' => trim($user->name.' '.($user->last_name ?? '')) ?: ($user->email ?: 'کاربر'),
            'mobile' => $user->phone ?: ('09'.str_pad((string) $user->id, 9, '0', STR_PAD_LEFT)),
            'email' => $user->email,
            'type' => 'individual',
            'status' => 'active',
        ]);
    }

    /**
     * سفارش‌های قابل مشاهده کاربر
     */
    public function ordersQueryFor(User $user): Builder
    {
        $customerIds = $this->customerIdsFor($user);

        return Order::query()
            ->where(function ($q) use ($user, $customerIds) {
                $q->where('user_id', $user->id);
                if ($customerIds !== []) {
                    $q->orWhereIn('customer_id', $customerIds);
                }
            });
    }

    /**
     * یک سفارش مشخص فقط اگر متعلق به کاربر باشد (ضد IDOR)
     */
    public function findOrderFor(User $user, Order $order): ?Order
    {
        if ($order->user_id === $user->id) {
            return $order;
        }

        if ($order->customer_id && in_array($order->customer_id, $this->customerIdsFor($user), true)) {
            return $order;
        }

        return null;
    }

    /**
     * رزروهای مشاوره قابل مشاهده کاربر
     */
    public function reservationsQueryFor(User $user): Builder
    {
        $customerIds = $this->customerIdsFor($user);

        return ConsultationReservation::query()
            ->where(function ($q) use ($user, $customerIds) {
                $q->where('user_id', $user->id);
                if ($customerIds !== []) {
                    $q->orWhereIn('customer_id', $customerIds);
                }
            });
    }

    /**
     * یک رزرو مشخص فقط اگر متعلق به کاربر باشد (ضد IDOR)
     */
    public function findReservationFor(User $user, ConsultationReservation $reservation): ?ConsultationReservation
    {
        if ($reservation->user_id === $user->id) {
            return $reservation;
        }

        if ($reservation->customer_id && in_array($reservation->customer_id, $this->customerIdsFor($user), true)) {
            return $reservation;
        }

        return null;
    }

    /**
     * تراکنش‌های کاربر — فقط پرداخت‌های سفارش‌های قابل مشاهده
     */
    public function paymentsQueryFor(User $user): Builder
    {
        return Payment::query()->whereIn('order_id', $this->ordersQueryFor($user)->select('id'));
    }

    /**
     * پیش‌فاکتورهای کاربر
     */
    public function quotesQueryFor(User $user): Builder
    {
        return Quote::query()->whereIn('customer_id', $this->customerIdsFor($user));
    }

    /**
     * یک پیش‌فاکتور فقط اگر متعلق به کاربر باشد (ضد IDOR)
     */
    public function findQuoteFor(User $user, Quote $quote): ?Quote
    {
        return in_array($quote->customer_id, $this->customerIdsFor($user), true) ? $quote : null;
    }

    // ---------- اتصال رکوردهای مهمان ----------

    /**
     * اتصال سفارش مهمان به حساب: فقط با شماره سفارش + کد رهگیری صحیح
     */
    public function claimOrder(User $user, string $orderNumber, string $trackingCode): Order
    {
        $order = Order::query()
            ->where('order_number', strtoupper(trim($orderNumber)))
            ->where('tracking_code', strtoupper(trim($trackingCode)))
            ->first();

        if (! $order) {
            throw ValidationException::withMessages([
                'claim' => 'ترکیب شماره سفارش و کد رهگیری معتبر نیست.',
            ]);
        }

        if ($order->user_id === $user->id) {
            throw ValidationException::withMessages(['claim' => 'این سفارش قبلاً به حساب شما متصل است.']);
        }

        // اگر سفارش به حساب کاربر دیگری متصل است، قابل سرقت نیست
        if ($order->user_id && $order->user_id !== $user->id) {
            throw ValidationException::withMessages(['claim' => 'این سفارش قابل اتصال به حساب شما نیست.']);
        }

        $order->update(['user_id' => $user->id]);

        // اتصال مشتری مهمان به کاربر اگر شماره موبایل همین سفارش با پروفایل کاربر یکی است
        if ($order->customer && $order->customer->mobile && empty($user->phone)) {
            $user->update(['phone' => $order->customer->mobile]);
        }

        return $order;
    }

    /**
     * اتصال رزرو مشاوره مهمان به حساب: با شماره رزرو (غیرقابل حدس)
     */
    public function claimReservation(User $user, string $reservationNumber): ConsultationReservation
    {
        $reservation = ConsultationReservation::query()
            ->where('reservation_number', strtoupper(trim($reservationNumber)))
            ->first();

        if (! $reservation) {
            throw ValidationException::withMessages(['claim' => 'شماره رزرو معتبر نیست.']);
        }

        if ($reservation->user_id === $user->id) {
            throw ValidationException::withMessages(['claim' => 'این رزرو قبلاً به حساب شما متصل است.']);
        }

        if ($reservation->user_id && $reservation->user_id !== $user->id) {
            throw ValidationException::withMessages(['claim' => 'این رزرو قابل اتصال به حساب شما نیست.']);
        }

        $reservation->update(['user_id' => $user->id]);

        if ($reservation->customer && $reservation->customer->mobile && empty($user->phone)) {
            $user->update(['phone' => $reservation->customer->mobile]);
        }

        return $reservation;
    }

    /**
     * اعلان داخلی برای کاربر — از زیرساخت user_notifications موجود
     */
    public function notifyUser(User $user, string $type, string $title, string $message, array $data = []): void
    {
        try {
            DB::table('user_notifications')->insert([
                'user_id' => $user->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'is_read' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('account user notification failed', ['error' => $e->getMessage()]);
        }
    }
}

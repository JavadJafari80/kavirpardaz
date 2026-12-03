<?php

namespace Packages\Consultation\Services;

use App\Helpers\GeneralHelper;
use Packages\Consultation\Models\ConsultationConsultant;
use Packages\Consultation\Models\ConsultationMeetingType;
use Packages\Consultation\Models\ConsultationReservation;
use Packages\Consultation\Models\ConsultationTopic;
use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * چرخه عمر رزرو — ایجاد با قفل رقابتی، گذار وضعیت با تاریخچه، تغییر زمان و انقضا.
 */
class ConsultationReservationService
{
    public function __construct(
        private ConsultationPricingEngine $pricing,
        private ConsultationAvailabilityService $availability,
    ) {}

    /**
     * ثبت رزرو از فرایند وب‌سایت — امن در برابر رزرو هم‌زمان.
     * وضعیت نهایی: pending_payment (اگر مبلغ > 0) یا confirmed (جلسه رایگان).
     *
     * @param  array{id?: int, first_name: string, last_name: string, mobile: string, company_name?: ?string,
     *        business_type?: ?string, city?: ?string, job_title?: ?string, email?: ?string, customer_note?: ?string,
     *        topic_ids: int[], meeting_type_key: string, duration_minutes: int, starts_at: string}  $data
     */
    public function createFromBooking(array $data, ?User $user = null): ConsultationReservation
    {
        [$topics, $type, $duration, $startsAt] = $this->resolveSelection($data);

        $maxTopics = ConsultationSettings::maxTopics();
        $minTopics = ConsultationSettings::minTopics();

        if (count($topics) < $minTopics || count($topics) > $maxTopics) {
            throw ValidationException::withMessages([
                'topics' => 'تعداد موضوعات انتخابی باید بین '.ConsultationSettings::minTopics().' و '.$maxTopics.' باشد.',
            ]);
        }

        if ($type->allowedDurationIds() !== [] && ! in_array($duration->id, $type->allowedDurationIds(), true)) {
            throw ValidationException::withMessages(['duration' => 'این مدت برای نوع برگزاری انتخابی مجاز نیست.']);
        }

        $mobile = preg_replace('/\D+/', '', (string) $data['mobile']);
        if (! preg_match('/^09\d{9}$/', $mobile)) {
            throw ValidationException::withMessages(['mobile' => 'شماره موبایل معتبر نیست.']);
        }

        // سقف رزرو فعال هم‌زمان برای یک شماره
        $activeCount = ConsultationReservation::query()
            ->whereIn('status', [ConsultationReservation::STATUS_PENDING_PAYMENT, ConsultationReservation::STATUS_CONFIRMED])
            ->where('mobile', $mobile)
            ->count();
        if ($activeCount >= ConsultationSettings::maxActivePerMobile()) {
            throw ValidationException::withMessages([
                'mobile' => 'شما رزرو فعال دیگری دارید. ابتدا آن رزرو را تکمیل یا لغو کنید.',
            ]);
        }

        $quote = $this->pricing->quote($topics, $type, $duration->minutes);
        $endsAt = $startsAt->copy()->addMinutes($duration->minutes);

        return DB::transaction(function () use ($data, $topics, $type, $duration, $startsAt, $endsAt, $quote, $mobile, $user) {
            // بررسی مجدد ظرفیت با قفل ردیف‌های هم‌پوشان — جلوگیری از رزرو هم‌زمان
            if (! $this->availability->isRangeAvailable($startsAt, $duration->minutes)) {
                throw ValidationException::withMessages([
                    'slot' => 'متأسفانه این ساعت همین حالا رزرو شد. لطفاً ساعت دیگری انتخاب کنید.',
                ]);
            }

            $customer = Customer::withTrashed()->firstOrCreate(
                ['mobile' => $mobile],
                ['full_name' => trim($data['first_name'].' '.$data['last_name']), 'type' => Customer::TYPE_INDIVIDUAL, 'status' => Customer::STATUS_ACTIVE]
            );
            if ($customer->trashed()) {
                $customer->restore();
            }

            $isFree = $quote['total'] === 0;

            $reservation = ConsultationReservation::create([
                'reservation_number' => 'CR-'.now()->format('Ymd').'-'.strtoupper(GeneralHelper::generateRandomCode(6, 'alphanumeric')),
                'consultant_id' => ConsultationConsultant::defaultConsultant()?->id,
                'customer_id' => $customer->id,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'mobile' => $mobile,
                'company_name' => $data['company_name'] ?? null,
                'business_type' => $data['business_type'] ?? null,
                'city' => $data['city'] ?? null,
                'job_title' => $data['job_title'] ?? null,
                'email' => $data['email'] ?? null,
                'customer_note' => $data['customer_note'] ?? null,
                'meeting_type_id' => $type->id,
                'duration_minutes' => $duration->minutes,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'amount_base' => $quote['base'],
                'amount_surcharge' => array_sum(array_column($quote['surcharges'], 'amount')),
                'amount_discount' => array_sum(array_column($quote['discounts'], 'amount')),
                'amount_total' => $quote['total'],
                'pricing_snapshot' => $quote,
                'status' => $isFree ? ConsultationReservation::STATUS_CONFIRMED : ConsultationReservation::STATUS_PENDING_PAYMENT,
                'payment_deadline_at' => $isFree ? null : now()->addMinutes(ConsultationSettings::paymentDeadlineMinutes()),
                'source' => ConsultationReservation::SOURCE_WEBSITE,
                'user_id' => $user?->id,
            ]);

            foreach (array_values($topics) as $index => $topic) {
                $reservation->topics()->create([
                    'topic_id' => $topic->id,
                    'title_snapshot' => $topic->title,
                    'price_snapshot' => $topic->base_price,
                    'sort' => $index,
                ]);
            }

            $reservation->statusHistories()->create([
                'from_status' => null,
                'to_status' => $reservation->status,
                'user_id' => $user?->id,
                'note' => 'ثبت رزرو از وب‌سایت — مبلغ: '.$quote['total'].' تومان',
            ]);

            return $reservation;
        });
    }

    /**
     * ثبت جلسه دستی توسط مدیر — بدون عبور از پرداخت
     */
    public function createFromAdmin(array $data, User $admin): ConsultationReservation
    {
        $data['meeting_type_key'] = $data['meeting_type_key'];
        [$topics, $type, $duration, $startsAt] = $this->resolveSelection($data);

        $quote = $this->pricing->quote($topics, $type, $duration->minutes);
        $endsAt = $startsAt->copy()->addMinutes($duration->minutes);

        return DB::transaction(function () use ($data, $topics, $type, $duration, $startsAt, $endsAt, $quote, $admin) {
            if (! $this->availability->isRangeAvailable($startsAt, $duration->minutes)) {
                throw ValidationException::withMessages([
                    'slot' => 'این بازه زمانی ظرفیت آزاد ندارد.',
                ]);
            }

            $mobile = preg_replace('/\D+/', '', (string) ($data['mobile'] ?? ''));
            $customer = null;
            if (preg_match('/^09\d{9}$/', $mobile)) {
                $customer = Customer::withTrashed()->firstOrCreate(
                    ['mobile' => $mobile],
                    ['full_name' => trim(($data['first_name'] ?? '').' '.($data['last_name'] ?? '')), 'type' => Customer::TYPE_INDIVIDUAL, 'status' => Customer::STATUS_ACTIVE]
                );
                if ($customer->trashed()) {
                    $customer->restore();
                }
            }

            $reservation = ConsultationReservation::create([
                'reservation_number' => 'CR-'.now()->format('Ymd').'-'.strtoupper(GeneralHelper::generateRandomCode(6, 'alphanumeric')),
                'consultant_id' => ConsultationConsultant::defaultConsultant()?->id,
                'customer_id' => $customer?->id,
                'first_name' => $data['first_name'] ?? 'جلسه داخلی',
                'last_name' => $data['last_name'] ?? '—',
                'mobile' => $mobile ?: '0900000000',
                'meeting_type_id' => $type->id,
                'duration_minutes' => $duration->minutes,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'amount_base' => $quote['base'],
                'amount_surcharge' => array_sum(array_column($quote['surcharges'], 'amount')),
                'amount_discount' => array_sum(array_column($quote['discounts'], 'amount')),
                'amount_total' => $quote['total'],
                'pricing_snapshot' => $quote,
                'status' => ConsultationReservation::STATUS_CONFIRMED,
                'paid_at' => now(),
                'meeting_link' => $data['meeting_link'] ?? null,
                'admin_note' => $data['admin_note'] ?? null,
                'source' => ConsultationReservation::SOURCE_ADMIN,
                'user_id' => $admin->id,
            ]);

            foreach (array_values($topics) as $index => $topic) {
                $reservation->topics()->create([
                    'topic_id' => $topic->id,
                    'title_snapshot' => $topic->title,
                    'price_snapshot' => $topic->base_price,
                    'sort' => $index,
                ]);
            }

            $reservation->statusHistories()->create([
                'from_status' => null,
                'to_status' => ConsultationReservation::STATUS_CONFIRMED,
                'user_id' => $admin->id,
                'note' => 'ثبت دستی جلسه توسط مدیر',
            ]);

            return $reservation;
        });
    }

    /**
     * قطعی‌سازی رزرو پس از پرداخت موفق سفارش — Idempotent.
     * از OrderObserver فراخوانی می‌شود؛ پاسخ تکراری کال‌بک رزرو تکراری نمی‌سازد.
     */
    public function confirmByOrder(Order $order, ?string $note = null): ?ConsultationReservation
    {
        $reservation = ConsultationReservation::where('order_id', $order->id)->first();

        if (! $reservation || $reservation->status !== ConsultationReservation::STATUS_PENDING_PAYMENT) {
            return null; // قبلاً قطعی/لغو/منقضی شده — پرداخت تکراری اثری ندارد
        }

        $reservation->update([
            'status' => ConsultationReservation::STATUS_CONFIRMED,
            'paid_at' => now(),
        ]);

        $reservation->statusHistories()->create([
            'from_status' => ConsultationReservation::STATUS_PENDING_PAYMENT,
            'to_status' => ConsultationReservation::STATUS_CONFIRMED,
            'user_id' => null,
            'note' => $note ?? 'پرداخت موفق سفارش '.$order->order_number,
        ]);

        $this->notify($reservation, 'payment_confirmed');

        return $reservation;
    }

    /**
     * گذار وضعیت با اعتبارسنجی نقشه گذارها + ثبت تاریخچه
     */
    public function transition(ConsultationReservation $reservation, string $toStatus, ?User $user = null, ?string $note = null): ConsultationReservation
    {
        if ($reservation->status === $toStatus) {
            return $reservation;
        }

        if (! $reservation->canTransitionTo($toStatus)) {
            throw ValidationException::withMessages([
                'status' => 'گذار از «'.ConsultationReservation::STATUSES[$reservation->status].'» به «'.(ConsultationReservation::STATUSES[$toStatus] ?? $toStatus).'» مجاز نیست.',
            ]);
        }

        $from = $reservation->status;
        $reservation->update(['status' => $toStatus]);

        $reservation->statusHistories()->create([
            'from_status' => $from,
            'to_status' => $toStatus,
            'user_id' => $user?->id,
            'note' => $note,
        ]);

        $events = [
            ConsultationReservation::STATUS_CANCELLED => 'reservation_cancelled',
            ConsultationReservation::STATUS_CONFIRMED => 'reservation_confirmed',
            ConsultationReservation::STATUS_COMPLETED => 'session_completed',
        ];
        if (isset($events[$toStatus])) {
            $this->notify($reservation, $events[$toStatus]);
        }

        if ($toStatus === ConsultationReservation::STATUS_CANCELLED) {
            try {
                app(\App\Services\Wallet\ConsultationWalletRefundService::class)
                    ->refundIfEligible($reservation->fresh(), $user);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $reservation->fresh();
    }

    /**
     * تغییر زمان جلسه — ظرفیت بازه جدید مجدداً بررسی می‌شود
     */
    public function reschedule(ConsultationReservation $reservation, $newStartsAt, ?User $user = null, ?string $note = null): ConsultationReservation
    {
        if (! in_array($reservation->status, [ConsultationReservation::STATUS_PENDING_PAYMENT, ConsultationReservation::STATUS_CONFIRMED], true)) {
            throw ValidationException::withMessages(['status' => 'تغییر زمان برای این وضعیت مجاز نیست.']);
        }

        $newStartsAt = $newStartsAt instanceof \Carbon\CarbonInterface ? $newStartsAt->copy() : \Carbon\Carbon::parse($newStartsAt);
        $newEndsAt = $newStartsAt->copy()->addMinutes($reservation->duration_minutes);

        return DB::transaction(function () use ($reservation, $newStartsAt, $newEndsAt, $user, $note) {
            $conflicts = ConsultationReservation::query()
                ->whereIn('status', ConsultationReservation::OCCUPYING)
                ->where('id', '!=', $reservation->id)
                ->where('starts_at', '<', $newEndsAt)
                ->where('ends_at', '>', $newStartsAt)
                ->lockForUpdate()
                ->count();

            if ($conflicts > 0) {
                throw ValidationException::withMessages(['slot' => 'بازه زمانی جدید ظرفیت آزاد ندارد.']);
            }

            $availability = app(ConsultationAvailabilityService::class);
            // بررسی کامل بازه جدید (ساعت کاری/تعطیلی/ظرفیت) — رزرو فعلی مستثنا می‌شود
            if (! $availability->isRangeAvailable($newStartsAt, $reservation->duration_minutes, $reservation->id)) {
                throw ValidationException::withMessages(['slot' => 'بازه زمانی جدید در ساعت کاری/آزاد نیست.']);
            }

            $from = $reservation->starts_at->copy();
            $reservation->update(['starts_at' => $newStartsAt, 'ends_at' => $newEndsAt]);

            $reservation->statusHistories()->create([
                'from_status' => $reservation->getOriginal('status'),
                'to_status' => $reservation->status,
                'user_id' => $user?->id,
                'note' => ($note ? $note.' — ' : '').'تغییر زمان از '.$from->format('Y-m-d H:i').' به '.$newStartsAt->format('Y-m-d H:i'),
            ]);

            $this->notify($reservation, 'reservation_rescheduled');

            return $reservation;
        });
    }

    /**
     * انقضای رزروهای موقتیِ گذشته از مهلت — با کرون و lazy فراخوانی می‌شود
     */
    public function expirePending(): int
    {
        return $this->availability->expireOverduePending();
    }

    // ---------- internals ----------

    /**
     * اعتبارسنجی و resolve انتخاب‌ها (موضوعات فعال، نوع فعال، مدت فعال، آینده بودن)
     *
     * @return array{0: array<int, ConsultationTopic>, 1: ConsultationMeetingType, 2: \Packages\Consultation\Models\ConsultationDuration, 3: \Carbon\Carbon}
     */
    private function resolveSelection(array $data): array
    {
        $topicIds = array_map('intval', array_unique($data['topic_ids'] ?? []));
        if ($topicIds === []) {
            throw ValidationException::withMessages(['topics' => 'حداقل یک موضوع مشاوره انتخاب کنید.']);
        }

        $topics = ConsultationTopic::active()->whereIn('id', $topicIds)->get()->keyBy('id');
        foreach ($topicIds as $id) {
            if (! isset($topics[$id])) {
                throw ValidationException::withMessages(['topics' => 'یکی از موضوعات انتخابی فعال نیست.']);
            }
        }
        $ordered = array_map(fn ($id) => $topics[$id], $topicIds);

        $type = ConsultationMeetingType::query()->where('key', $data['meeting_type_key'] ?? '')->first();
        if (! $type || ! $type->is_active) {
            throw ValidationException::withMessages(['meeting_type' => 'نوع برگزاری انتخابی فعال نیست.']);
        }

        $duration = \Packages\Consultation\Models\ConsultationDuration::query()
            ->active()
            ->where('minutes', (int) ($data['duration_minutes'] ?? 0))
            ->first();
        if (! $duration) {
            throw ValidationException::withMessages(['duration' => 'مدت جلسه انتخابی معتبر نیست.']);
        }

        $startsAt = \Carbon\Carbon::parse($data['starts_at']);
        if ($startsAt->lt(now()->addHours(ConsultationSettings::minLeadHours()))) {
            throw ValidationException::withMessages(['slot' => 'زمان انتخاب‌شده معتبر نیست.']);
        }

        return [$ordered, $type, $duration, $startsAt];
    }

    private function notify(ConsultationReservation $reservation, string $event): void
    {
        try {
            \Packages\Consultation\Jobs\SendConsultationNotification::dispatch($reservation->id, $event);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('consultation notification dispatch failed', [
                'reservation' => $reservation->id,
                'event' => $event,
                'error' => $e->getMessage(),
            ]);
        }

        // پنل کاربری: اعلان داخلی برای کاربر متصل به رزرو
        if ($reservation->user_id) {
            try {
                $user = \App\Models\User::find($reservation->user_id);
                if ($user) {
                    $titles = [
                        'payment_confirmed' => 'جلسه مشاوره شما قطعی شد',
                        'reservation_confirmed' => 'جلسه مشاوره شما قطعی شد',
                        'reservation_rescheduled' => 'زمان جلسه مشاوره تغییر کرد',
                        'reservation_cancelled' => 'جلسه مشاوره لغو شد',
                        'session_completed' => 'جلسه مشاوره برگزار شد',
                    ];
                    if (isset($titles[$event])) {
                        app(\App\Services\Account\AccountService::class)->notifyUser(
                            $user,
                            $event,
                            $titles[$event],
                            $titles[$event].' — شماره رزرو '.$reservation->reservation_number,
                            ['reservation_number' => $reservation->reservation_number]
                        );
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('account consultation notification failed', ['error' => $e->getMessage()]);
            }
        }
    }
}

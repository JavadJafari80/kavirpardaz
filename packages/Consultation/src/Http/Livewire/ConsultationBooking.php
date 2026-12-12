<?php

namespace Packages\Consultation\Http\Livewire;

use App\Helpers\FormatHelper;
use App\Livewire\Concerns\WithProvinceCitySelect;
use Packages\Consultation\Models\ConsultationDuration;
use Packages\Consultation\Models\ConsultationMeetingType;
use Packages\Consultation\Models\ConsultationTopic;
use Packages\Consultation\Services\ConsultationAvailabilityService;
use Packages\Consultation\Services\ConsultationPaymentCoordinator;
use Packages\Consultation\Services\ConsultationPricingEngine;
use Packages\Consultation\Services\ConsultationReservationService;
use Packages\Consultation\Services\ConsultationSettings;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Morilog\Jalali\CalendarUtils;
use Morilog\Jalali\Jalalian;

/**
 * فرایند مرحله‌ای رزرو جلسه مشاوره — همه بررسی‌های حساس سمت سرور.
 * به‌صورت nested در صفحه عمومی consultation.blade.php رندر می‌شود.
 */
class ConsultationBooking extends Component
{
    use WithProvinceCitySelect;

    public int $step = 1;

    /** @var int[] موضوعات انتخاب‌شده به ترتیب انتخاب */
    public array $selectedTopics = [];

    // مرحله ۲ — مشخصات
    public string $first_name = '';

    public string $last_name = '';

    public string $mobile = '';

    public string $company_name = '';

    public string $business_type = '';

    public string $city = '';

    public string $job_title = '';

    public string $email = '';

    public string $customer_note = '';

    // مرحله ۳ و ۴
    public string $typeKey = '';

    public ?int $durationId = null;

    // مرحله ۵ — تاریخ و ساعت
    public int $jalaliYear = 0;

    public int $jalaliMonth = 0;

    public ?string $selectedDate = null; // Y-m-d میلادی

    public ?string $selectedSlot = null; // H:i

    public array $slots = [];

    public bool $dayClosed = false;

    public ?string $dayClosedReason = null;

    /** پیش‌نمایش قیمت مرحله مرور */
    public ?array $quote = null;

    public function mount(): void
    {
        $jalali = Jalalian::now();
        $this->jalaliYear = $jalali->getYear();
        $this->jalaliMonth = $jalali->getMonth();

        // پیش‌فرض: کاربر واردشده
        if (Auth::check()) {
            $user = Auth::user();
            $nameParts = preg_split('/\s+/u', trim($user->name ?? ''));
            $this->first_name = $nameParts[0] ?? '';
            $this->last_name = $nameParts[1] ?? ($nameParts[0] ?? '');
            $this->mobile = $user->phone ?? '';
            $this->email = $user->email ?? '';
            $this->city = (string) ($user->city ?? '');
            $this->hydrateProvinceCitySelect($this->city);
        }
    }

    // ---------- ناوبری ----------

    public function goToStep(int $step): void
    {
        if ($step > 1 && $this->selectedTopics === []) {
            $this->addError('step', 'ابتدا حداقل یک موضوع مشاوره انتخاب کنید.');

            return;
        }
        if ($step > 2) {
            try {
                $this->validate([
                    'first_name' => 'required|string|max:60',
                    'last_name' => 'required|string|max:60',
                    'mobile' => ['required', 'regex:/^09\d{9}$/'],
                    'email' => 'nullable|email|max:120',
                ], [
                    'first_name.required' => 'نام الزامی است.',
                    'last_name.required' => 'نام خانوادگی الزامی است.',
                    'mobile.required' => 'شماره موبایل الزامی است.',
                    'mobile.regex' => 'شماره موبایل معتبر نیست (نمونه: 09121234567).',
                    'email.email' => 'فرمت ایمیل صحیح نیست.',
                ]);
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->step = 2;

                throw $e;
            }
        }
        if ($step > 3 && $this->typeKey === '') {
            $this->addError('step', 'نوع برگزاری را انتخاب کنید.');
            $this->step = 3;

            return;
        }
        if ($step > 4 && $this->durationId === null) {
            $this->addError('step', 'مدت جلسه را انتخاب کنید.');
            $this->step = 4;

            return;
        }
        if ($step > 5 && ($this->selectedDate === null || $this->selectedSlot === null)) {
            $this->addError('step', 'روز و ساعت جلسه را انتخاب کنید.');
            $this->step = 5;

            return;
        }

        $this->resetErrorBag();
        $this->step = $step;
        if ($step === 6) {
            $this->buildQuote();
        }
    }

    // ---------- مرحله ۱: موضوعات ----------

    public function toggleTopic(int $id): void
    {
        $index = array_search($id, $this->selectedTopics, true);
        if ($index !== false) {
            unset($this->selectedTopics[$index]);
            $this->selectedTopics = array_values($this->selectedTopics);

            return;
        }

        if (count($this->selectedTopics) >= ConsultationSettings::maxTopics()) {
            $this->addError('topics', 'حداکثر '.ConsultationSettings::maxTopics().' موضوع می‌توانید انتخاب کنید.');

            return;
        }

        $this->selectedTopics[] = $id;
        $this->selectedTopics = array_values($this->selectedTopics);
        $this->resetErrorBag('topics');
    }

    // ---------- مرحله ۵: تقویم ----------

    public function navigateMonth(int $direction): void
    {
        $this->jalaliMonth += $direction;
        if ($this->jalaliMonth > 12) {
            $this->jalaliMonth = 1;
            $this->jalaliYear++;
        }
        if ($this->jalaliMonth < 1) {
            $this->jalaliMonth = 12;
            $this->jalaliYear--;
        }
        $this->selectedDate = null;
        $this->selectedSlot = null;
        $this->slots = [];
        $this->dayClosed = false;
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $date;
        $this->selectedSlot = null;
        $this->loadSlots();
    }

    public function loadSlots(): void
    {
        $this->slots = [];
        $this->dayClosed = false;
        $this->dayClosedReason = null;

        if (! $this->selectedDate || $this->durationId === null) {
            return;
        }

        $duration = ConsultationDuration::active()->where('id', $this->durationId)->first();
        if (! $duration) {
            $this->dayClosed = true;
            $this->dayClosedReason = 'مدت جلسه معتبر نیست.';

            return;
        }

        $result = app(ConsultationAvailabilityService::class)->slotsFor(Carbon::parse($this->selectedDate), $duration->minutes);
        $this->dayClosed = $result['closed'];
        $this->dayClosedReason = $result['reason'];
        $this->slots = $result['slots'];
    }

    public function selectSlot(string $slot): void
    {
        // اعتبارسنجی مجدد سمت سرور — ساعت هنوز آزاد است؟
        if (! $this->selectedDate || $this->durationId === null) {
            return;
        }
        $duration = ConsultationDuration::active()->where('id', $this->durationId)->first();
        if (! $duration) {
            return;
        }

        $result = app(ConsultationAvailabilityService::class)->slotsFor(Carbon::parse($this->selectedDate), $duration->minutes);
        $valid = collect($result['slots'])->first(fn ($s) => $s['start'] === $slot);

        if (! $valid) {
            $this->addError('slot', 'این ساعت دیگر آزاد نیست. ساعت دیگری انتخاب کنید.');
            $this->slots = $result['slots'];

            return;
        }

        $this->selectedSlot = $slot;
        $this->resetErrorBag('slot');
    }

    // ---------- مرحله ۶: مرور و پرداخت ----------

    public function buildQuote(): void
    {
        try {
            [$topics, $type, $duration] = $this->resolvedSelection();
            $this->quote = app(ConsultationPricingEngine::class)->quote($topics, $type, $duration->minutes);
        } catch (\Throwable $e) {
            $this->quote = null;
            $this->addError('quote', $e->getMessage());
        }
    }

    public function confirmBooking()
    {
        $this->resetErrorBag();

        try {
            $this->syncProvinceCityNames();

            $reservation = app(ConsultationReservationService::class)->createFromBooking([
                'first_name' => $this->first_name,
                'last_name' => $this->last_name,
                'mobile' => $this->mobile,
                'company_name' => $this->company_name ?: null,
                'business_type' => $this->business_type ?: null,
                'city' => $this->city ?: null,
                'job_title' => $this->job_title ?: null,
                'email' => $this->email ?: null,
                'customer_note' => $this->customer_note ?: null,
                'topic_ids' => $this->selectedTopics,
                'meeting_type_key' => $this->typeKey,
                'duration_minutes' => $this->durationMinutes(),
                'starts_at' => $this->selectedDate.' '.$this->selectedSlot.':00',
            ], Auth::user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($key === 'topics' || $key === 'slot' ? $key : 'quote', $messages[0]);
            }
            $this->step = 5;

            return null;
        }

        $reservation->refresh();

        // اطلاع‌رسانی ثبت رزرو
        \Packages\Consultation\Jobs\SendConsultationNotification::dispatch($reservation->id, 'reservation_created');

        if ($reservation->amount_total === 0) {
            // جلسه رایگان — قطعی است
            return redirect()->route('consultation.status', ['number' => $reservation->reservation_number]);
        }

        // هدایت به درگاه — سفارش از زیرساخت موجود
        $response = app(ConsultationPaymentCoordinator::class)->startPayment($reservation);

        if ($response === null) {
            return redirect()->route('consultation.status', ['number' => $reservation->reservation_number]);
        }

        return $response;
    }

    // ---------- داده‌های نمایش ----------

    public function getTopicsProperty()
    {
        return ConsultationTopic::active()->get();
    }

    public function getTypesProperty()
    {
        return ConsultationMeetingType::active()->get();
    }

    public function getDurationsProperty()
    {
        $base = ConsultationDuration::active()->get();
        $type = $this->typeKey !== '' ? ConsultationMeetingType::where('key', $this->typeKey)->first() : null;

        if ($type && $type->allowedDurationIds() !== []) {
            $allowed = $type->allowedDurationIds();
            $base = $base->filter(fn ($d) => in_array($d->id, $allowed, true));
        }

        return $base->values();
    }

    public function getSelectedTopicsModelsProperty()
    {
        return ConsultationTopic::whereIn('id', $this->selectedTopics)
            ->get()
            ->sortBy(fn ($t) => array_search($t->id, $this->selectedTopics))
            ->values();
    }

    /**
     * گرید تقویم شمسی ماه جاری ناوبری
     *
     * @return array{year: int, month: string, weeks: array<int, array<int, ?array{date: string, jday: int, disabled: bool, isToday: bool}>>}
     */
    public function getCalendarProperty(): array
    {
        $todayJ = Jalalian::now();
        $horizon = now()->addDays(ConsultationSettings::bookingHorizonDays())->startOfDay();

        // روز اول ماه جلالی به میلادی
        [$gy, $gm, $gd] = CalendarUtils::toGregorian($this->jalaliYear, $this->jalaliMonth, 1);
        $monthStart = Carbon::create($gy, $gm, $gd, 0, 0, 0);
        $monthLength = CalendarUtils::jalaliMonthLength($this->jalaliYear, $this->jalaliMonth);

        // weekday شنبه = ستون اول؛ Carbon::dayOfWeek: شنبه=6
        $firstWeekday = ($monthStart->dayOfWeek + 1) % 7; // شنبه=0 … جمعه=6

        $cells = [];
        for ($i = 0; $i < $firstWeekday; $i++) {
            $cells[] = null;
        }

        for ($day = 1; $day <= $monthLength; $day++) {
            [$gy, $gm, $gd] = CalendarUtils::toGregorian($this->jalaliYear, $this->jalaliMonth, $day);
            $date = Carbon::create($gy, $gm, $gd, 0, 0, 0);

            $isPast = $date->lt(now()->startOfDay());
            $beyondHorizon = $date->gt($horizon);
            $cells[] = [
                'date' => $date->format('Y-m-d'),
                'jday' => $day,
                'disabled' => $isPast || $beyondHorizon,
                'isToday' => $date->isToday(),
            ];
        }

        $weeks = array_chunk($cells, 7);
        $monthName = FormatHelper::jalaliMonthLabel($this->jalaliYear, $this->jalaliMonth);

        return ['year' => $this->jalaliYear, 'month' => $monthName, 'weeks' => $weeks];
    }

    public function getSelectedDateJalaliProperty(): ?string
    {
        if (! $this->selectedDate) {
            return null;
        }

        return FormatHelper::faDate($this->selectedDate);
    }

    public function getSelectedTypeProperty()
    {
        return $this->typeKey !== '' ? ConsultationMeetingType::where('key', $this->typeKey)->first() : null;
    }

    public function getSelectedDurationMinutesProperty(): int
    {
        return $this->durationMinutes();
    }

    public function getMaxTopicsProperty(): int
    {
        return ConsultationSettings::maxTopics();
    }

    public function getMinTopicsProperty(): int
    {
        return ConsultationSettings::minTopics();
    }

    public function getCancellationPolicyProperty(): string
    {
        return ConsultationSettings::cancellationPolicy();
    }

    public function getReschedulePolicyProperty(): string
    {
        return ConsultationSettings::reschedulePolicy();
    }

    public function getPaymentDeadlineProperty(): int
    {
        return ConsultationSettings::paymentDeadlineMinutes();
    }

    // ---------- internals ----------

    private function durationMinutes(): int
    {
        if ($this->durationId === null) {
            return 0;
        }

        return (int) (ConsultationDuration::find($this->durationId)?->minutes ?? 0);
    }

    private function resolvedSelection(): array
    {
        $topics = ConsultationTopic::whereIn('id', $this->selectedTopics)->get()
            ->sortBy(fn ($t) => array_search($t->id, $this->selectedTopics))
            ->values()->all();

        $type = ConsultationMeetingType::where('key', $this->typeKey)->firstOrFail();
        $duration = ConsultationDuration::active()->findOrFail($this->durationId);

        return [$topics, $type, $duration];
    }

    public function render()
    {
        return view('livewire.public.consultation-booking', $this->provinceCitySelectData());
    }
}

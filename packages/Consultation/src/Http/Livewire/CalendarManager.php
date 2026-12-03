<?php

namespace Packages\Consultation\Http\Livewire;

use Packages\Consultation\Models\ConsultationBlockedSlot;
use Packages\Consultation\Models\ConsultationDuration;
use Packages\Consultation\Models\ConsultationMeetingType;
use Packages\Consultation\Models\ConsultationReservation;
use Packages\Consultation\Models\ConsultationTopic;
use Packages\Consultation\Models\ConsultationWorkingHour;
use Packages\Consultation\Services\ConsultationAvailabilityService;
use Packages\Consultation\Services\ConsultationReservationService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Morilog\Jalali\CalendarUtils;
use Morilog\Jalali\Jalalian;

/**
 * تقویم مدیریت جلسات — نمای ماهانه با جزئیات روزانه، مسدودسازی و ثبت دستی.
 */
class CalendarManager extends Component
{
    public int $jalaliYear = 0;

    public int $jalaliMonth = 0;

    public ?string $selectedDate = null;

    public array $dayReservations = [];

    public array $daySlots = [];

    public bool $dayClosed = false;

    public ?string $dayClosedReason = null;

    // ثبت دستی جلسه
    public bool $showManualForm = false;

    public string $manual_first_name = '';

    public string $manual_last_name = '';

    public string $manual_mobile = '';

    public string $manual_type_key = 'online';

    public ?int $manual_duration_id = null;

    public ?string $manual_slot = null;

    public array $manual_topic_ids = [];

    public string $manual_note = '';

    public function mount(): void
    {
        $jalali = Jalalian::now();
        $this->jalaliYear = $jalali->getYear();
        $this->jalaliMonth = $jalali->getMonth();
        $this->selectedDate = now()->toDateString();
        $this->loadDay();
    }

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
    }

    public function selectDay(string $date): void
    {
        $this->selectedDate = $date;
        $this->loadDay();
    }

    public function loadDay(): void
    {
        $this->dayReservations = [];
        $this->daySlots = [];
        $this->dayClosed = false;
        $this->dayClosedReason = null;

        if (! $this->selectedDate) {
            return;
        }

        $date = Carbon::parse($this->selectedDate);

        $this->dayReservations = ConsultationReservation::query()
            ->with(['topics', 'meetingType'])
            ->whereDate('starts_at', $date->toDateString())
            ->whereIn('status', ConsultationReservation::OCCUPYING)
            ->orderBy('starts_at')
            ->get()
            ->toArray();

        $duration = (int) (ConsultationDuration::active()->orderBy('minutes')->first()?->minutes ?? 30);
        $result = app(ConsultationAvailabilityService::class)->slotsFor($date, $duration);
        $this->dayClosed = $result['closed'];
        $this->dayClosedReason = $result['reason'];
        $this->daySlots = $result['slots'];
    }

    public function openManualForm(string $slot = ''): void
    {
        $this->manual_slot = $slot !== '' ? $slot : null;
        $this->manual_first_name = '';
        $this->manual_last_name = '';
        $this->manual_mobile = '';
        $this->manual_type_key = 'online';
        $this->manual_duration_id = null;
        $this->manual_topic_ids = [];
        $this->manual_note = '';
        $this->showManualForm = true;
        $this->resetErrorBag();
    }

    public function updatedManualDurationId(): void
    {
        if ($this->selectedDate && $this->manual_duration_id) {
            $duration = ConsultationDuration::find($this->manual_duration_id);
            if ($duration) {
                $result = app(ConsultationAvailabilityService::class)->slotsFor(Carbon::parse($this->selectedDate), $duration->minutes);
                $this->daySlots = $result['slots'];
                $this->dayClosed = $result['closed'];
            }
        }
    }

    public function saveManual(): void
    {
        $this->validate([
            'manual_first_name' => 'required|string|max:60',
            'manual_last_name' => 'required|string|max:60',
            'manual_mobile' => ['required', 'regex:/^09\d{9}$/'],
            'manual_type_key' => 'required|exists:consultation_meeting_types,key',
            'manual_duration_id' => 'required|exists:consultation_durations,id',
            'manual_slot' => 'required|string|date_format:H:i',
            'manual_topic_ids' => 'required|array|min:1',
        ], [
            'manual_first_name.required' => 'نام الزامی است.',
            'manual_mobile.required' => 'موبایل الزامی است.',
            'manual_mobile.regex' => 'شماره موبایل معتبر نیست.',
            'manual_slot.required' => 'ساعت جلسه را انتخاب کنید.',
            'manual_topic_ids.required' => 'حداقل یک موضوع انتخاب کنید.',
        ]);

        try {
            $reservation = app(ConsultationReservationService::class)->createFromAdmin([
                'first_name' => $this->manual_first_name,
                'last_name' => $this->manual_last_name,
                'mobile' => $this->manual_mobile,
                'meeting_type_key' => $this->manual_type_key,
                'duration_minutes' => ConsultationDuration::find($this->manual_duration_id)->minutes,
                'starts_at' => $this->selectedDate.' '.$this->manual_slot.':00',
                'topic_ids' => $this->manual_topic_ids,
                'admin_note' => $this->manual_note ?: null,
            ], auth()->user());

            session()->flash('success', 'جلسه دستی ثبت شد: '.$reservation->reservation_number);
            $this->showManualForm = false;
            $this->loadDay();
        } catch (\Illuminate\Validation\ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $mapped = str_starts_with($key, 'manual_') ? $key : 'manual_'.$key;
                $this->addError($mapped, $messages[0]);
            }
        }
    }

    public function blockDay(): void
    {
        $this->validate(['selectedDate' => 'required|date']);

        ConsultationBlockedSlot::create([
            'kind' => 'block',
            'date' => $this->selectedDate,
            'start_time' => null,
            'end_time' => null,
            'reason' => 'مسدودسازی از تقویم',
            'user_id' => auth()->id(),
        ]);

        session()->flash('success', 'این تاریخ مسدود شد.');
        $this->loadDay();
    }

    public function unblockDay(): void
    {
        ConsultationBlockedSlot::query()->whereDate('date', $this->selectedDate)->delete();
        session()->flash('success', 'مسدودسازی این تاریخ حذف شد.');
        $this->loadDay();
    }

    public function getCalendarProperty(): array
    {
        $horizon = now()->addDays(30)->startOfDay();

        [$gy, $gm, $gd] = CalendarUtils::toGregorian($this->jalaliYear, $this->jalaliMonth, 1);
        $monthStart = Carbon::create($gy, $gm, $gd, 0, 0, 0);
        $monthLength = CalendarUtils::jalaliMonthLength($this->jalaliYear, $this->jalaliMonth);
        $firstWeekday = ($monthStart->dayOfWeek + 1) % 7;

        $counts = ConsultationReservation::query()
            ->whereIn('status', ConsultationReservation::OCCUPYING)
            ->whereBetween('starts_at', [$monthStart->copy()->startOfDay(), $monthStart->copy()->addDays($monthLength)->endOfDay()])
            ->get()
            ->groupBy(fn ($r) => $r->starts_at->toDateString())
            ->map->count();

        $blocks = ConsultationBlockedSlot::query()
            ->whereBetween('date', [$monthStart->toDateString(), $monthStart->copy()->addDays($monthLength)->toDateString()])
            ->get()
            ->keyBy(fn ($b) => $b->date->toDateString());

        $cells = [];
        for ($i = 0; $i < $firstWeekday; $i++) {
            $cells[] = null;
        }

        for ($day = 1; $day <= $monthLength; $day++) {
            [$gy, $gm, $gd] = CalendarUtils::toGregorian($this->jalaliYear, $this->jalaliMonth, $day);
            $date = Carbon::create($gy, $gm, $gd, 0, 0, 0);
            $key = $date->toDateString();

            $cells[] = [
                'date' => $key,
                'jday' => $day,
                'count' => $counts[$key] ?? 0,
                'blocked' => $blocks->has($key),
                'isToday' => $date->isToday(),
            ];
        }

        return [
            'year' => $this->jalaliYear,
            'month' => \App\Helpers\FormatHelper::jalaliMonthLabel($this->jalaliYear, $this->jalaliMonth),
            'weeks' => array_chunk($cells, 7),
        ];
    }

    public function getSelectedDateJalaliProperty(): ?string
    {
        return $this->selectedDate ? \App\Helpers\FormatHelper::faDate($this->selectedDate) : null;
    }

    public function render()
    {
        return view('livewire.admin.consultation.calendar-manager', [
            'topics' => ConsultationTopic::active()->get(),
            'meetingTypes' => ConsultationMeetingType::active()->get(),
            'durations' => ConsultationDuration::active()->get(),
        ])->layout('admin.layouts.master');
    }
}

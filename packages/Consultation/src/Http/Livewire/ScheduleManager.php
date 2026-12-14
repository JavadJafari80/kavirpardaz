<?php

namespace Packages\Consultation\Http\Livewire;

use Packages\Consultation\Models\ConsultationBlockedSlot;
use Packages\Consultation\Models\ConsultationWorkingHour;
use App\Services\ActivityLogger;
use Packages\Consultation\Services\ConsultationSettings;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

class ScheduleManager extends Component
{
    // بازه کاری
    public bool $showHourForm = false;

    public ?int $editingHourId = null;

    public int $day_of_week = 6;

    public string $start_time = '09:00';

    public string $end_time = '13:00';

    public int $capacity = 1;

    public int $buffer_minutes = 0;

    public bool $hour_active = true;

    public string $hour_note = '';

    // مسدودسازی/تعطیلی
    public bool $showBlockForm = false;

    public ?int $editingBlockId = null;

    public string $block_kind = 'block';

    public string $block_date = '';

    public string $block_start_time = '';

    public string $block_end_time = '';

    public string $block_reason = '';

    public function openHourCreate(int $dayOfWeek): void
    {
        $this->editingHourId = null;
        $this->day_of_week = $dayOfWeek;
        $this->start_time = '09:00';
        $this->end_time = '13:00';
        $this->capacity = 1;
        $this->buffer_minutes = ConsultationSettings::bufferMinutes();
        $this->hour_active = true;
        $this->hour_note = '';
        $this->showHourForm = true;
        $this->resetErrorBag();
    }

    public function editHour(int $id): void
    {
        $hour = ConsultationWorkingHour::findOrFail($id);
        $this->editingHourId = $id;
        $this->day_of_week = $hour->day_of_week;
        $this->start_time = $hour->start_time;
        $this->end_time = $hour->end_time;
        $this->capacity = $hour->capacity;
        $this->buffer_minutes = $hour->buffer_minutes;
        $this->hour_active = $hour->is_active;
        $this->hour_note = (string) $hour->note;
        $this->showHourForm = true;
        $this->resetErrorBag();
    }

    public function saveHour(): void
    {
        $this->validate([
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'capacity' => 'integer|min:1|max:50',
            'buffer_minutes' => 'integer|min:0|max:120',
        ], [
            'end_time.after' => 'ساعت پایان باید بعد از ساعت شروع باشد.',
        ]);

        $data = [
            'day_of_week' => $this->day_of_week,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'capacity' => $this->capacity,
            'buffer_minutes' => $this->buffer_minutes,
            'is_active' => $this->hour_active,
            'note' => $this->hour_note ?: null,
        ];

        if ($this->editingHourId) {
            ConsultationWorkingHour::findOrFail($this->editingHourId)->update($data);
            ActivityLogger::log('update', 'ویرایش بازه کاری مشاوره', 'consultation');
        } else {
            ConsultationWorkingHour::create($data);
            ActivityLogger::log('create', 'ایجاد بازه کاری مشاوره', 'consultation');
        }

        $this->showHourForm = false;
        session()->flash('success', 'بازه کاری ذخیره شد.');
    }

    public function deleteHour(int $id): void
    {
        ConsultationWorkingHour::findOrFail($id)->delete();
        ActivityLogger::log('delete', 'حذف بازه کاری مشاوره', 'consultation');
        session()->flash('success', 'بازه کاری حذف شد.');
    }

    public function toggleHour(int $id): void
    {
        $hour = ConsultationWorkingHour::findOrFail($id);
        $hour->update(['is_active' => ! $hour->is_active]);
    }

    // ---------- مسدودسازی ----------

    public function openBlockCreate(): void
    {
        $this->editingBlockId = null;
        $this->block_kind = 'block';
        $this->block_date = now()->format('Y-m-d');
        $this->block_start_time = '';
        $this->block_end_time = '';
        $this->block_reason = '';
        $this->showBlockForm = true;
        $this->resetErrorBag();
    }

    public function saveBlock(): void
    {
        $this->validate([
            'block_kind' => 'required|in:holiday,block,leave',
            'block_date' => 'required|date',
            'block_start_time' => 'nullable|date_format:H:i',
            'block_end_time' => 'nullable|date_format:H:i|required_with:block_start_time|after:block_start_time',
            'block_reason' => 'nullable|string|max:200',
        ], [
            'block_date.required' => 'تاریخ مسدودسازی الزامی است.',
            'block_end_time.after' => 'ساعت پایان باید بعد از ساعت شروع باشد.',
        ]);

        ConsultationBlockedSlot::create([
            'kind' => $this->block_kind,
            'date' => $this->block_date,
            'start_time' => $this->block_start_time ?: null,
            'end_time' => $this->block_end_time ?: null,
            'reason' => $this->block_reason ?: null,
            'user_id' => auth()->id(),
        ]);

        ActivityLogger::log('create', 'مسدودسازی زمان مشاوره: '.fa_date($this->block_date), 'consultation');

        $this->showBlockForm = false;
        session()->flash('success', 'مسدودسازی ثبت شد.');
    }

    public function deleteBlock(int $id): void
    {
        ConsultationBlockedSlot::findOrFail($id)->delete();
        ActivityLogger::log('delete', 'حذف مسدودسازی مشاوره', 'consultation');
        session()->flash('success', 'مسدودسازی حذف شد.');
    }

    public function render()
    {
        $hours = ConsultationWorkingHour::orderBy('day_of_week')->orderBy('start_time')->get()->groupBy('day_of_week');

        return view('livewire.admin.consultation.schedule-manager', [
            'hoursByDay' => $hours,
            'dayLabels' => ConsultationWorkingHour::dayLabels(),
            'blocked' => ConsultationBlockedSlot::orderByDesc('date')->limit(30)->get(),
        ])->layout('admin.layouts.master');
    }
}

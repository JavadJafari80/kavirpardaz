<?php

namespace Packages\Consultation\Http\Livewire;

use Packages\Consultation\Models\ConsultationDuration;
use Packages\Consultation\Models\ConsultationMeetingType;
use App\Services\ActivityLogger;
use Livewire\Attributes\Layout;
use Livewire\Component;

class TypeManager extends Component
{
    public ?int $editingId = null;

    public bool $showForm = false;

    public string $key = '';

    public string $title = '';

    public string $description = '';

    /** @var int[] مدت‌های مجاز (خالی = همه) */
    public array $allowed_duration_ids = [];

    public string $call_direction = 'consultant';

    public string $address = '';

    public string $meeting_link = '';

    public bool $is_active = true;

    public int $sort_order = 0;

    public function openCreate(): void
    {
        $this->resetForm();
        $this->editingId = null;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $type = ConsultationMeetingType::findOrFail($id);
        $this->editingId = $id;
        $this->key = $type->key;
        $this->title = $type->title;
        $this->description = (string) $type->description;
        $this->allowed_duration_ids = $type->allowedDurationIds();
        $this->call_direction = (string) $type->setting('call_direction', 'consultant');
        $this->address = (string) $type->setting('address', '');
        $this->meeting_link = (string) $type->setting('meeting_link', '');
        $this->is_active = $type->is_active;
        $this->sort_order = $type->sort_order;
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $this->validate([
            'key' => 'required|string|alpha_dash|max:30|unique:consultation_meeting_types,key,'.($this->editingId ?? 'NULL'),
            'title' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'call_direction' => 'in:consultant,customer',
            'sort_order' => 'integer|min:0',
        ], [
            'key.required' => 'کلید نوع برگزاری الزامی است (phone/online/in_person).',
            'key.unique' => 'این کلید قبلاً ثبت شده است.',
            'title.required' => 'عنوان الزامی است.',
        ]);

        $settings = [
            'call_direction' => $this->call_direction,
            'address' => $this->address ?: null,
            'meeting_link' => $this->meeting_link ?: null,
            'allowed_duration_ids' => $this->allowed_duration_ids ?: null,
        ];

        $data = [
            'key' => $this->key,
            'title' => $this->title,
            'description' => $this->description ?: null,
            'settings' => $settings,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ];

        if ($this->editingId) {
            $type = ConsultationMeetingType::findOrFail($this->editingId);
            $type->update($data);
            ActivityLogger::log('update', 'ویرایش نوع برگزاری: '.$type->title, 'consultation');
        } else {
            $type = ConsultationMeetingType::create($data);
            ActivityLogger::log('create', 'ایجاد نوع برگزاری: '.$type->title, 'consultation');
        }

        $this->showForm = false;
        $this->resetForm();
        session()->flash('success', 'نوع برگزاری ذخیره شد.');
    }

    public function toggleActive(int $id): void
    {
        $type = ConsultationMeetingType::findOrFail($id);
        $type->update(['is_active' => ! $type->is_active]);
        ActivityLogger::log('update', 'تغییر وضعیت نوع برگزاری: '.$type->title, 'consultation');
    }

    private function resetForm(): void
    {
        $this->key = '';
        $this->title = '';
        $this->description = '';
        $this->allowed_duration_ids = [];
        $this->call_direction = 'consultant';
        $this->address = '';
        $this->meeting_link = '';
        $this->is_active = true;
        $this->sort_order = (int) (ConsultationMeetingType::max('sort_order') + 1);
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.admin.consultation.type-manager', [
            'types' => ConsultationMeetingType::orderBy('sort_order')->orderBy('id')->get(),
            'durations' => ConsultationDuration::active()->get(),
        ])->layout('admin.layouts.master');
    }
}

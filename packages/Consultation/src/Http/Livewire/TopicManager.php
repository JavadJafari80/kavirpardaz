<?php

namespace Packages\Consultation\Http\Livewire;

use Packages\Consultation\Models\ConsultationTopic;
use App\Services\ActivityLogger;
use Livewire\Attributes\Layout;
use Livewire\Component;

class TopicManager extends Component
{
    public ?int $editingId = null;

    public bool $showForm = false;

    public string $title = '';

    public string $description = '';

    public string $icon = 'fas fa-comments';

    public $base_price = '';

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
        $topic = ConsultationTopic::findOrFail($id);
        $this->editingId = $id;
        $this->title = $topic->title;
        $this->description = (string) $topic->description;
        $this->icon = $topic->icon;
        $this->base_price = $topic->base_price ?? '';
        $this->is_active = $topic->is_active;
        $this->sort_order = $topic->sort_order;
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $this->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'icon' => 'required|string|max:80',
            'base_price' => 'nullable|integer|min:0',
            'sort_order' => 'integer|min:0',
        ], [
            'title.required' => 'عنوان موضوع الزامی است.',
            'base_price.integer' => 'قیمت پایه باید عدد باشد.',
        ]);

        $data = [
            'title' => $this->title,
            'description' => $this->description ?: null,
            'icon' => $this->icon,
            'base_price' => $this->base_price !== '' && $this->base_price !== null ? (int) $this->base_price : null,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ];

        if ($this->editingId) {
            $topic = ConsultationTopic::findOrFail($this->editingId);
            $topic->update($data);
            ActivityLogger::log('update', 'ویرایش موضوع مشاوره: '.$topic->title, 'consultation');
        } else {
            $topic = ConsultationTopic::create($data);
            ActivityLogger::log('create', 'ایجاد موضوع مشاوره: '.$topic->title, 'consultation');
        }

        $this->showForm = false;
        $this->resetForm();
        session()->flash('success', 'موضوع مشاوره ذخیره شد.');
    }

    public function toggleActive(int $id): void
    {
        $topic = ConsultationTopic::findOrFail($id);
        $topic->update(['is_active' => ! $topic->is_active]);
        ActivityLogger::log('update', 'تغییر وضعیت موضوع مشاوره: '.$topic->title, 'consultation');
    }

    public function delete(int $id): void
    {
        $topic = ConsultationTopic::findOrFail($id);
        ActivityLogger::log('delete', 'حذف موضوع مشاوره: '.$topic->title, 'consultation');
        $topic->delete();
        session()->flash('success', 'موضوع حذف شد.');
    }

    public function moveUp(int $id): void
    {
        $topic = ConsultationTopic::findOrFail($id);
        $previous = ConsultationTopic::where('sort_order', '<=', $topic->sort_order)
            ->where('id', '!=', $topic->id)
            ->orderByDesc('sort_order')->orderByDesc('id')->first();
        if ($previous) {
            [$topic->sort_order, $previous->sort_order] = [$previous->sort_order, $topic->sort_order];
            $topic->save();
            $previous->save();
        }
    }

    private function resetForm(): void
    {
        $this->title = '';
        $this->description = '';
        $this->icon = 'fas fa-comments';
        $this->base_price = '';
        $this->is_active = true;
        $this->sort_order = (int) (ConsultationTopic::max('sort_order') + 1);
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.admin.consultation.topic-manager', [
            'topics' => ConsultationTopic::orderBy('sort_order')->orderBy('id')->get(),
        ])->layout('admin.layouts.master');
    }
}

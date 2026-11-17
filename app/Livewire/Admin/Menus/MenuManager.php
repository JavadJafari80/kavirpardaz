<?php

namespace App\Livewire\Admin\Menus;

use App\Models\AdminSection;
use App\Models\AdminSubsection;
use App\Services\ActivityLogger;
use Livewire\Component;

class MenuManager extends Component
{
    public $sections = [];

    public $showSectionModal = false;

    public $showSubsectionModal = false;

    public $editingSectionId = null;

    public $sectionName = '';

    public $sectionIcon = 'fas fa-folder';

    public $editingSubsectionId = null;

    public $subsectionSectionId = null;

    public $subsectionName = '';

    public $subsectionLink = '';

    public $subsectionIcon = 'fas fa-link';

    protected $rules = [
        'sectionName' => 'required|string|max:100',
        'sectionIcon' => 'nullable|string|max:100',
        'subsectionName' => 'required|string|max:100',
        'subsectionLink' => 'required|string|max:255',
        'subsectionIcon' => 'nullable|string|max:100',
        'subsectionSectionId' => 'required|exists:admin_sections,id',
    ];

    protected $listeners = [
        'iconSelected' => 'handleIconSelected',
    ];

    public function mount(): void
    {
        $this->loadSections();
    }

    public function loadSections(): void
    {
        $this->sections = AdminSection::with('subsections')->orderBy('id')->get();
    }

    public function handleIconSelected($payload = null, $target = null): void
    {
        if (is_array($payload)) {
            $icon = $payload['icon'] ?? '';
            $target = $payload['target'] ?? $target;
        } else {
            $icon = $payload;
        }

        if ($target === 'sectionIcon') {
            $this->sectionIcon = $icon;
        }

        if ($target === 'subsectionIcon') {
            $this->subsectionIcon = $icon;
        }
    }

    public function openSectionModal($sectionId = null): void
    {
        $this->resetValidation();
        $this->editingSectionId = $sectionId;

        if ($sectionId) {
            $section = AdminSection::findOrFail($sectionId);
            $this->sectionName = $section->name;
            $this->sectionIcon = $section->icon ?? 'fas fa-folder';
        } else {
            $this->sectionName = '';
            $this->sectionIcon = 'fas fa-folder';
        }

        $this->showSectionModal = true;
    }

    public function saveSection(): void
    {
        $this->validate([
            'sectionName' => 'required|string|max:100',
            'sectionIcon' => 'nullable|string|max:100',
        ]);

        if ($this->editingSectionId) {
            $section = AdminSection::findOrFail($this->editingSectionId);
            $section->update([
                'name' => $this->sectionName,
                'icon' => $this->sectionIcon,
            ]);
            ActivityLogger::log('update', 'ویرایش بخش منو: '.$section->name, 'menus', $section);
            session()->flash('success', 'بخش منو بروزرسانی شد.');
        } else {
            $section = AdminSection::create([
                'name' => $this->sectionName,
                'icon' => $this->sectionIcon,
            ]);
            ActivityLogger::log('create', 'ایجاد بخش منو: '.$section->name, 'menus', $section);
            session()->flash('success', 'بخش منو ایجاد شد.');
        }

        $this->showSectionModal = false;
        $this->loadSections();
    }

    public function deleteSection($sectionId): void
    {
        $section = AdminSection::findOrFail($sectionId);
        $name = $section->name;
        $section->delete();

        ActivityLogger::log('delete', 'حذف بخش منو: '.$name, 'menus');
        session()->flash('success', 'بخش منو حذف شد.');
        $this->loadSections();
    }

    public function openSubsectionModal($sectionId, $subsectionId = null): void
    {
        $this->resetValidation();
        $this->subsectionSectionId = $sectionId;
        $this->editingSubsectionId = $subsectionId;

        if ($subsectionId) {
            $sub = AdminSubsection::findOrFail($subsectionId);
            $this->subsectionName = $sub->name;
            $this->subsectionLink = $sub->link;
            $this->subsectionIcon = $sub->icon ?? 'fas fa-link';
        } else {
            $this->subsectionName = '';
            $this->subsectionLink = '';
            $this->subsectionIcon = 'fas fa-link';
        }

        $this->showSubsectionModal = true;
    }

    public function saveSubsection(): void
    {
        $this->validate([
            'subsectionName' => 'required|string|max:100',
            'subsectionLink' => 'required|string|max:255',
            'subsectionIcon' => 'nullable|string|max:100',
            'subsectionSectionId' => 'required|exists:admin_sections,id',
        ]);

        $link = '/'.ltrim($this->subsectionLink, '/');

        if ($this->editingSubsectionId) {
            $sub = AdminSubsection::findOrFail($this->editingSubsectionId);
            $sub->update([
                'name' => $this->subsectionName,
                'link' => $link,
                'icon' => $this->subsectionIcon,
                'section_id' => $this->subsectionSectionId,
            ]);
            ActivityLogger::log('update', 'ویرایش زیرمنو: '.$sub->name, 'menus', $sub);
            session()->flash('success', 'زیرمنو بروزرسانی شد.');
        } else {
            $sub = AdminSubsection::create([
                'name' => $this->subsectionName,
                'link' => $link,
                'icon' => $this->subsectionIcon,
                'section_id' => $this->subsectionSectionId,
            ]);
            ActivityLogger::log('create', 'ایجاد زیرمنو: '.$sub->name, 'menus', $sub);
            session()->flash('success', 'زیرمنو ایجاد شد.');
        }

        $this->showSubsectionModal = false;
        $this->loadSections();
    }

    public function deleteSubsection($subsectionId): void
    {
        $sub = AdminSubsection::findOrFail($subsectionId);
        $name = $sub->name;
        $sub->roles()->detach();
        $sub->delete();

        ActivityLogger::log('delete', 'حذف زیرمنو: '.$name, 'menus');
        session()->flash('success', 'زیرمنو حذف شد.');
        $this->loadSections();
    }

    public function render()
    {
        return view('livewire.admin.menus.menu-manager')
            ->layout('admin.layouts.master');
    }
}

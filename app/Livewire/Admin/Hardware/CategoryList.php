<?php

namespace App\Livewire\Admin\Hardware;

use App\Models\Hardware\HwCategory;
use App\Services\Hardware\HardwareCategoryService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class CategoryList extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public ?int $parentId = null;

    public string $description = '';

    public bool $isActive = true;

    public string $sortOrder = '0';

    public string $metaTitle = '';

    public string $metaDescription = '';

    public function openForm(?int $id = null): void
    {
        $this->resetValidation();
        $this->editingId = $id;

        if ($id) {
            $cat = HwCategory::findOrFail($id);
            $this->name = $cat->name;
            $this->slug = $cat->slug;
            $this->parentId = $cat->parent_id;
            $this->description = (string) $cat->description;
            $this->isActive = $cat->is_active;
            $this->sortOrder = (string) $cat->sort_order;
            $this->metaTitle = (string) $cat->meta_title;
            $this->metaDescription = (string) $cat->meta_description;
        } else {
            $this->reset(['name', 'slug', 'parentId', 'description', 'metaTitle', 'metaDescription']);
            $this->isActive = true;
            $this->sortOrder = '0';
        }

        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
    }

    public function save(HardwareCategoryService $service): void
    {
        $cat = $this->editingId ? HwCategory::findOrFail($this->editingId) : null;
        $service->save($cat, [
            'name' => $this->name,
            'slug' => $this->slug,
            'parent_id' => $this->parentId,
            'description' => $this->description,
            'is_active' => $this->isActive,
            'sort_order' => $this->sortOrder,
            'meta_title' => $this->metaTitle,
            'meta_description' => $this->metaDescription,
        ], Auth::user());

        session()->flash('success', 'دسته‌بندی ذخیره شد.');
        $this->closeForm();
    }

    public function delete(int $id, HardwareCategoryService $service): void
    {
        $service->delete(HwCategory::findOrFail($id), Auth::user());
        session()->flash('success', 'دسته‌بندی حذف شد.');
    }

    public function render(HardwareCategoryService $service)
    {
        return view('livewire.admin.hardware.category-list', [
            'tree' => $service->tree(),
            'flat' => HwCategory::orderBy('name')->get(),
        ])->extends('admin.layouts.master')->section('main');
    }
}

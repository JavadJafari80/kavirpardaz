<?php

namespace App\Livewire\Admin\Hardware;

use App\Models\Hardware\HwAttribute;
use App\Models\Hardware\HwAttributeValue;
use App\Models\Hardware\HwCategory;
use App\Services\Hardware\HardwareAttributeService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class AttributeList extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public string $type = HwAttribute::TYPE_SELECT;

    public bool $isActive = true;

    public bool $isFilterable = true;

    public bool $showOnProduct = true;

    public array $categoryIds = [];

    public ?int $managingValuesFor = null;

    public string $valueLabel = '';

    public string $valueSlug = '';

    public function openForm(?int $id = null): void
    {
        $this->resetValidation();
        $this->editingId = $id;

        if ($id) {
            $attr = HwAttribute::with('categories')->findOrFail($id);
            $this->name = $attr->name;
            $this->slug = $attr->slug;
            $this->description = (string) $attr->description;
            $this->type = $attr->type;
            $this->isActive = $attr->is_active;
            $this->isFilterable = $attr->is_filterable;
            $this->showOnProduct = $attr->show_on_product;
            $this->categoryIds = $attr->categories->pluck('id')->map(fn ($v) => (string) $v)->all();
        } else {
            $this->reset(['name', 'slug', 'description', 'categoryIds']);
            $this->type = HwAttribute::TYPE_SELECT;
            $this->isActive = true;
            $this->isFilterable = true;
            $this->showOnProduct = true;
        }

        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
    }

    public function save(HardwareAttributeService $service): void
    {
        $attr = $this->editingId ? HwAttribute::findOrFail($this->editingId) : null;
        $service->saveAttribute($attr, [
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'type' => $this->type,
            'is_active' => $this->isActive,
            'is_filterable' => $this->isFilterable,
            'show_on_product' => $this->showOnProduct,
            'category_ids' => $this->categoryIds,
        ], Auth::user());

        session()->flash('success', 'ویژگی ذخیره شد.');
        $this->closeForm();
    }

    public function delete(int $id, HardwareAttributeService $service): void
    {
        $service->deleteAttribute(HwAttribute::findOrFail($id), Auth::user());
        session()->flash('success', 'ویژگی حذف شد.');
    }

    public function manageValues(int $id): void
    {
        $this->managingValuesFor = $id;
        $this->valueLabel = '';
        $this->valueSlug = '';
    }

    public function closeValues(): void
    {
        $this->managingValuesFor = null;
    }

    public function addValue(HardwareAttributeService $service): void
    {
        $attr = HwAttribute::findOrFail($this->managingValuesFor);
        $service->saveValue($attr, null, [
            'value' => $this->valueLabel,
            'slug' => $this->valueSlug,
        ], Auth::user());
        $this->valueLabel = '';
        $this->valueSlug = '';
        session()->flash('success', 'مقدار اضافه شد.');
    }

    public function deleteValue(int $id, HardwareAttributeService $service): void
    {
        $service->deleteValue(HwAttributeValue::findOrFail($id), Auth::user());
    }

    public function render()
    {
        return view('livewire.admin.hardware.attribute-list', [
            'attributes' => HwAttribute::with(['values', 'categories'])->orderBy('sort_order')->orderBy('name')->get(),
            'types' => HwAttribute::TYPES,
            'categories' => HwCategory::orderBy('name')->get(),
            'valueRows' => $this->managingValuesFor
                ? HwAttributeValue::where('attribute_id', $this->managingValuesFor)->orderBy('sort_order')->get()
                : collect(),
        ])->extends('admin.layouts.master')->section('main');
    }
}

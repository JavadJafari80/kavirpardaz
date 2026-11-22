<?php

namespace App\Livewire\Admin\Hardware;

use App\Models\Hardware\HwBrand;
use App\Services\Hardware\HardwareBrandService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class BrandList extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public string $website = '';

    public bool $isActive = true;

    public string $metaTitle = '';

    public string $metaDescription = '';

    public $logo;

    protected $queryString = ['search'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openForm(?int $id = null): void
    {
        $this->resetValidation();
        $this->editingId = $id;
        $this->logo = null;

        if ($id) {
            $brand = HwBrand::findOrFail($id);
            $this->name = $brand->name;
            $this->slug = $brand->slug;
            $this->description = (string) $brand->description;
            $this->website = (string) $brand->website;
            $this->isActive = $brand->is_active;
            $this->metaTitle = (string) $brand->meta_title;
            $this->metaDescription = (string) $brand->meta_description;
        } else {
            $this->reset(['name', 'slug', 'description', 'website', 'metaTitle', 'metaDescription']);
            $this->isActive = true;
        }

        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
    }

    public function save(HardwareBrandService $service): void
    {
        $brand = $this->editingId ? HwBrand::findOrFail($this->editingId) : null;
        $data = [
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'website' => $this->website,
            'is_active' => $this->isActive,
            'meta_title' => $this->metaTitle,
            'meta_description' => $this->metaDescription,
        ];

        if ($this->logo) {
            $this->validate(['logo' => 'image|max:2048']);
            $data['logo_path'] = $this->logo->store('hardware/brands', 'public');
        }

        $service->save($brand, $data, Auth::user());
        session()->flash('success', 'برند ذخیره شد.');
        $this->closeForm();
    }

    public function delete(int $id, HardwareBrandService $service): void
    {
        $service->delete(HwBrand::findOrFail($id), Auth::user());
        session()->flash('success', 'برند حذف شد.');
    }

    public function render()
    {
        $brands = HwBrand::query()
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.admin.hardware.brand-list', compact('brands'))
            ->extends('admin.layouts.master')
            ->section('main');
    }
}

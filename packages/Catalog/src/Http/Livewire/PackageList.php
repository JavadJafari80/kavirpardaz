<?php

namespace Packages\Catalog\Http\Livewire;

use Packages\Catalog\Models\ProductPackage;
use App\Services\ActivityLogger;
use Livewire\Component;

class PackageList extends Component
{
    public $packages = [];

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public float $price = 0;

    public bool $isActive = true;

    public string $sortOrder = '0';

    public function mount(): void
    {
        $this->load();
    }

    public function load(): void
    {
        $this->packages = ProductPackage::orderBy('sort_order')->orderBy('name')->get();
    }

    public function openForm(?int $packageId = null): void
    {
        $this->resetValidation();
        $this->editingId = $packageId;

        if ($packageId) {
            $package = ProductPackage::findOrFail($packageId);
            $this->name = $package->name;
            $this->slug = $package->slug;
            $this->description = $package->description ?? '';
            $this->price = (float) $package->price;
            $this->isActive = (bool) $package->is_active;
            $this->sortOrder = (string) $package->sort_order;
        } else {
            $this->name = '';
            $this->slug = '';
            $this->description = '';
            $this->price = 0;
            $this->isActive = true;
            $this->sortOrder = '0';
        }

        $this->showForm = true;
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->resetValidation();
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:200',
            'slug' => 'required|string|max:200|regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/|unique:product_packages,slug,'.($this->editingId ?? 'NULL').',id',
            'price' => 'nullable|numeric|min:0',
            'sort_order' => 'nullable|integer|min:0',
        ];
    }

    protected $messages = [
        'name.required' => 'نام بسته الزامی است.',
        'slug.required' => 'نامک بسته الزامی است.',
        'slug.regex' => 'نامک فقط می‌تواند شامل حروف کوچک انگلیسی، عدد و خط تیره باشد.',
        'slug.unique' => 'این نامک قبلاً استفاده شده است.',
        'price.numeric' => 'قیمت بسته باید عدد باشد.',
    ];

    public function savePackage(): void
    {
        $this->validate();

        try {
            if ($this->editingId) {
                $package = ProductPackage::findOrFail($this->editingId);
                $package->update([
                    'name' => $this->name,
                    'slug' => $this->slug,
                    'description' => $this->description,
                    'price' => $this->price,
                    'is_active' => $this->isActive,
                    'sort_order' => (int) $this->sortOrder,
                ]);
                ActivityLogger::log('update', 'ویرایش بسته محصول: '.$this->name, 'catalog', $package);
                session()->flash('success', 'بسته بروزرسانی شد.');
            } else {
                $package = ProductPackage::create([
                    'name' => $this->name,
                    'slug' => $this->slug,
                    'description' => $this->description,
                    'price' => $this->price,
                    'is_active' => $this->isActive,
                    'sort_order' => (int) $this->sortOrder,
                ]);
                ActivityLogger::log('create', 'ایجاد بسته محصول: '.$this->name, 'catalog', $package);
                session()->flash('success', 'بسته جدید ایجاد شد.');
            }

            $this->closeForm();
            $this->load();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره بسته.');
        }
    }

    public function togglePackage(int $packageId): void
    {
        $package = ProductPackage::findOrFail($packageId);
        $package->update(['is_active' => ! $package->is_active]);
        ActivityLogger::log('update', 'تغییر وضعیت بسته: '.$package->name, 'catalog', $package);
        session()->flash('success', 'وضعیت بسته تغییر کرد.');
        $this->load();
    }

    public function deletePackage(int $packageId): void
    {
        $package = ProductPackage::findOrFail($packageId);
        $name = $package->name;
        $package->delete();
        ActivityLogger::log('delete', 'حذف بسته محصول: '.$name, 'catalog');
        session()->flash('success', 'بسته حذف شد.');
        $this->load();
    }

    public function render()
    {
        return view('livewire.admin.catalog.package-list')
            ->layout('admin.layouts.master');
    }
}

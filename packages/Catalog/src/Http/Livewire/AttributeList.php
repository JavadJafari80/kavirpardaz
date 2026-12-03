<?php

namespace Packages\Catalog\Http\Livewire;

use Packages\Catalog\Models\ProductAttribute;
use App\Services\ActivityLogger;
use Livewire\Component;

class AttributeList extends Component
{
    public $productAttributes = [];

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $type = 'text';

    public string $options = '';

    public bool $isFilterable = false;

    public bool $isRequired = false;

    public string $sortOrder = '0';

    public const TYPES = [
        'text' => 'متن',
        'number' => 'عدد',
        'select' => 'لیست انتخابی',
        'boolean' => 'بله/خیر',
        'color' => 'رنگ',
    ];

    public function mount(): void
    {
        $this->load();
    }

    public function load(): void
    {
        $this->productAttributes = ProductAttribute::orderBy('sort_order')->orderBy('name')->get();
    }

    public function openForm(?int $attributeId = null): void
    {
        $this->resetValidation();
        $this->editingId = $attributeId;

        if ($attributeId) {
            $attribute = ProductAttribute::findOrFail($attributeId);
            $this->name = $attribute->name;
            $this->slug = $attribute->slug;
            $this->type = $attribute->type;
            $this->options = is_array($attribute->options) ? implode("\n", $attribute->options) : '';
            $this->isFilterable = (bool) $attribute->is_filterable;
            $this->isRequired = (bool) $attribute->is_required;
            $this->sortOrder = (string) $attribute->sort_order;
        } else {
            $this->name = '';
            $this->slug = '';
            $this->type = 'text';
            $this->options = '';
            $this->isFilterable = false;
            $this->isRequired = false;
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
            'name' => 'required|string|max:150',
            'slug' => 'required|string|max:150|regex:/^[a-z0-9_-]+$/|unique:product_attributes,slug,'.($this->editingId ?? 'NULL').',id',
            'type' => 'required|in:text,number,select,boolean,color',
            'options' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
        ];
    }

    protected $messages = [
        'name.required' => 'نام ویژگی الزامی است.',
        'slug.required' => 'نامک ویژگی الزامی است.',
        'slug.regex' => 'نامک فقط می‌تواند شامل حروف کوچک انگلیسی، عدد، خط تیره و زیرخط باشد.',
        'slug.unique' => 'این نامک قبلاً ثبت شده است.',
    ];

    public function saveAttribute(): void
    {
        $this->validate();

        try {
            $options = null;

            if ($this->type === 'select' && trim($this->options) !== '') {
                $options = array_filter(array_map('trim', explode("\n", $this->options)));
            }

            if ($this->editingId) {
                $attribute = ProductAttribute::findOrFail($this->editingId);
                $attribute->update([
                    'name' => $this->name,
                    'slug' => $this->slug,
                    'type' => $this->type,
                    'options' => $options,
                    'is_filterable' => $this->isFilterable,
                    'is_required' => $this->isRequired,
                    'sort_order' => (int) $this->sortOrder,
                ]);
                ActivityLogger::log('update', 'ویرایش ویژگی محصول: '.$this->name, 'catalog', $attribute);
                session()->flash('success', 'ویژگی بروزرسانی شد.');
            } else {
                $attribute = ProductAttribute::create([
                    'name' => $this->name,
                    'slug' => $this->slug,
                    'type' => $this->type,
                    'options' => $options,
                    'is_filterable' => $this->isFilterable,
                    'is_required' => $this->isRequired,
                    'sort_order' => (int) $this->sortOrder,
                ]);
                ActivityLogger::log('create', 'ایجاد ویژگی محصول: '.$this->name, 'catalog', $attribute);
                session()->flash('success', 'ویژگی جدید ایجاد شد.');
            }

            $this->closeForm();
            $this->load();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره ویژگی.');
        }
    }

    public function toggleAttribute(int $attributeId): void
    {
        $attribute = ProductAttribute::findOrFail($attributeId);
        $attribute->update(['is_active' => ! $attribute->is_active]);
        ActivityLogger::log('update', 'تغییر وضعیت ویژگی: '.$attribute->name, 'catalog', $attribute);
        session()->flash('success', 'وضعیت ویژگی تغییر کرد.');
        $this->load();
    }

    public function deleteAttribute(int $attributeId): void
    {
        $attribute = ProductAttribute::findOrFail($attributeId);
        $name = $attribute->name;
        $attribute->delete();
        ActivityLogger::log('delete', 'حذف ویژگی محصول: '.$name, 'catalog');
        session()->flash('success', 'ویژگی حذف شد.');
        $this->load();
    }

    public function render()
    {
        return view('livewire.admin.catalog.attribute-list')
            ->layout('admin.layouts.master');
    }
}

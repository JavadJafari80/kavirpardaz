<?php

namespace Packages\Catalog\Http\Livewire;

use Packages\Catalog\Models\ProductCategory;
use App\Services\ActivityLogger;
use Packages\Catalog\Services\ProductCatalogService;
use Livewire\Component;

class CategoryList extends Component
{
    public $categories = [];

    public $tree = [];

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public ?int $parentId = null;

    public string $description = '';

    public string $icon = 'fas fa-tag';

    public string $sortOrder = '0';

    public bool $isActive = true;

    public function mount(): void
    {
        $this->loadCategories();
    }

    public function loadCategories(): void
    {
        $this->categories = ProductCategory::with('parent')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->toArray();

        $this->tree = $this->buildTree();
    }

    private function buildTree(): array
    {
        $byId = [];
        $roots = [];

        foreach ($this->categories as $category) {
            $category['children'] = [];
            $byId[$category['id']] = $category;
        }

        foreach ($this->categories as $category) {
            if ($category['parent_id'] !== null && isset($byId[$category['parent_id']])) {
                $byId[$category['parent_id']]['children'][] = &$byId[$category['id']];
            } else {
                $roots[] = &$byId[$category['id']];
            }
        }

        return $roots;
    }

    public string $menuTitle = '';

    public function openForm(?int $categoryId = null): void
    {
        $this->resetValidation();
        $this->editingId = $categoryId;

        if ($categoryId) {
            $category = ProductCategory::findOrFail($categoryId);
            $this->name = $category->name;
            $this->menuTitle = $category->menu_title ?? '';
            $this->slug = $category->slug;
            $this->parentId = $category->parent_id;
            $this->description = $category->description ?? '';
            $this->icon = $category->icon ?? 'fas fa-tag';
            $this->sortOrder = (string) $category->sort_order;
            $this->isActive = (bool) $category->is_active;
        } else {
            $this->name = '';
            $this->menuTitle = '';
            $this->slug = '';
            $this->parentId = null;
            $this->description = '';
            $this->icon = 'fas fa-tag';
            $this->sortOrder = '0';
            $this->isActive = true;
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
            'slug' => 'nullable|string|max:150|unique:product_categories,slug,'.($this->editingId ?? 'NULL').',id',
            'parent_id' => 'nullable|exists:product_categories,id',
            'description' => 'nullable|string|max:1000',
            'icon' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ];
    }

    protected $messages = [
        'name.required' => 'نام دسته‌بندی الزامی است.',
        'slug.unique' => 'این نامک قبلاً استفاده شده است.',
        'sort_order.integer' => 'ترتیب نمایش باید عدد باشد.',
    ];

    public function saveCategory(ProductCatalogService $catalog): void
    {
        $this->validate();

        try {
            if ($this->editingId) {
                $catalog->updateCategory(ProductCategory::findOrFail($this->editingId), [
                    'name' => $this->name,
                    'menu_title' => $this->menuTitle ?: null,
                    'slug' => $this->slug,
                    'parent_id' => $this->parentId,
                    'description' => $this->description,
                    'icon' => $this->icon,
                    'is_active' => $this->isActive,
                    'sort_order' => $this->sortOrder,
                ]);
                ActivityLogger::log('update', 'ویرایش دسته‌بندی محصول: '.$this->name, 'catalog', ProductCategory::findOrFail($this->editingId));
                session()->flash('success', 'دسته‌بندی بروزرسانی شد.');
            } else {
                $category = $catalog->createCategory([
                    'name' => $this->name,
                    'menu_title' => $this->menuTitle ?: null,
                    'slug' => $this->slug,
                    'parent_id' => $this->parentId,
                    'description' => $this->description,
                    'icon' => $this->icon,
                    'is_active' => $this->isActive,
                    'sort_order' => $this->sortOrder,
                ]);
                ActivityLogger::log('create', 'ایجاد دسته‌بندی محصول: '.$this->name, 'catalog', $category);
                session()->flash('success', 'دسته‌بندی جدید ایجاد شد.');
            }

            $this->closeForm();
            $this->loadCategories();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره دسته‌بندی.');
        }
    }

    public function toggleCategory(ProductCatalogService $catalog, int $categoryId): void
    {
        $category = ProductCategory::findOrFail($categoryId);
        $catalog->toggleCategory($category);
        ActivityLogger::log('update', 'تغییر وضعیت دسته‌بندی: '.$category->name.' -> '.($category->fresh()->is_active ? 'فعال' : 'غیرفعال'), 'catalog', $category);
        session()->flash('success', 'وضعیت دسته‌بندی تغییر کرد.');
        $this->loadCategories();
    }

    public function deleteCategory(ProductCatalogService $catalog, int $categoryId): void
    {
        try {
            $category = ProductCategory::findOrFail($categoryId);
            $name = $category->name;
            $catalog->deleteCategory($category);
            ActivityLogger::log('delete', 'حذف دسته‌بندی محصول: '.$name, 'catalog');
            session()->flash('success', 'دسته‌بندی حذف شد.');
            $this->loadCategories();
        } catch (\Throwable $e) {
            session()->flash('error', $e instanceof \Illuminate\Validation\ValidationException ? 'این دسته‌بندی دارای زیردسته یا محصول است.' : 'خطا در حذف دسته‌بندی.');
        }
    }

    public function render()
    {
        return view('livewire.admin.catalog.category-list')
            ->layout('admin.layouts.master');
    }
}

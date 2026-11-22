<?php

namespace App\Livewire\Admin\Catalog;

use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductCategory;
use App\Models\ProductPackage;
use App\Services\ActivityLogger;
use App\Services\ProductCatalogService;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;

class ProductList extends Component
{
    use WithPagination;

    public $search = '';

    public $typeFilter = '';

    public $categoryFilter = '';

    public $statusFilter = '';

    public $categories = [];

    public $productAttributes = [];

    public $packages = [];

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $type = Product::TYPE_MAIN;

    public ?int $categoryId = null;

    public string $sku = '';

    public string $shortDescription = '';

    public string $description = '';

    public string $specifications = '';

    public float $basePrice = 0;

    public string $priceType = 'fixed';

    public string $calculatorType = Product::CALCULATOR_MODULE;

    public string $menuTitle = '';

    public bool $showInMenu = true;

    public bool $isActive = true;

    public bool $isFeatured = false;

    public string $sortOrder = '0';

    /** attribute_id => value */
    public array $attributeValues = [];

    public array $packageSelected = [];

    public array $packageQuantities = [];

    public array $newImages = [];

    public array $existingImages = [];

    public array $imagesToDelete = [];

    public $imageUpload;

    public function mount(): void
    {
        $this->categories = ProductCategory::active()->orderBy('sort_order')->orderBy('name')->get();
        $this->productAttributes = ProductAttribute::active()->orderBy('sort_order')->orderBy('name')->get();
        $this->packages = ProductPackage::active()->orderBy('sort_order')->orderBy('name')->get();
        $this->loadProducts();
    }

    public function productsQuery()
    {
        return Product::with(['category', 'images', 'attributeValues.attribute', 'packages'])
            ->where('type', '!=', Product::TYPE_PHYSICAL)
            ->when($this->search, fn ($q) => $q->where(function ($query) {
                $query->where('name', 'like', "%{$this->search}%")
                    ->orWhere('slug', 'like', "%{$this->search}%")
                    ->orWhere('sku', 'like', "%{$this->search}%");
            }))
            ->when($this->typeFilter, fn ($q) => $q->where('type', $this->typeFilter))
            ->when($this->categoryFilter, fn ($q) => $q->where('category_id', $this->categoryFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('is_active', $this->statusFilter === '1'))
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    public function loadProducts(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openForm(?int $productId = null): void
    {
        $this->resetValidation();
        $this->editingId = $productId;
        $this->imageUpload = null;
        $this->newImages = [];
        $this->imagesToDelete = [];

        if ($productId) {
            $product = Product::with(['images', 'attributeValues', 'packages'])->findOrFail($productId);
            $this->name = $product->name;
            $this->slug = $product->slug;
            $this->type = $product->type;
            $this->categoryId = $product->category_id;
            $this->sku = $product->sku ?? '';
            $this->shortDescription = $product->short_description ?? '';
            $this->description = $product->description ?? '';
            $this->specifications = is_array($product->specifications) ? json_encode($product->specifications, JSON_UNESCAPED_UNICODE) : ($product->specifications ?? '');
            $this->basePrice = (float) $product->base_price;
            $this->priceType = $product->price_type;
            $this->calculatorType = $product->calculator_type ?: Product::CALCULATOR_MODULE;
            $this->menuTitle = $product->menu_title ?? '';
            $this->showInMenu = (bool) $product->show_in_menu;
            $this->isActive = (bool) $product->is_active;
            $this->isFeatured = (bool) $product->is_featured;
            $this->sortOrder = (string) $product->sort_order;

            $this->attributeValues = [];
            foreach ($product->attributeValues as $av) {
                $this->attributeValues[(string) $av->attribute_id] = $av->value;
            }

            $this->packageQuantities = [];
            $this->packageSelected = [];
            foreach ($product->packages as $pkg) {
                $pivot = optional($pkg->pivot);
                $this->packageQuantities[(string) $pkg->id] = (int) ($pivot->quantity ?? 1);
                $this->packageSelected[(string) $pkg->id] = true;
            }

            $this->existingImages = $product->images->map(fn ($img) => [
                'id' => $img->id,
                'path' => $img->path,
                'url' => $img->getUrl(),
                'alt' => $img->alt ?? '',
                'is_primary' => (bool) $img->is_primary,
                'sort_order' => $img->sort_order,
            ])->toArray();
        } else {
            $this->name = '';
            $this->slug = '';
            $this->type = Product::TYPE_MAIN;
            $this->categoryId = null;
            $this->sku = '';
            $this->shortDescription = '';
            $this->description = '';
            $this->specifications = '';
            $this->basePrice = 0;
            $this->priceType = 'fixed';
            $this->calculatorType = Product::CALCULATOR_MODULE;
            $this->menuTitle = '';
            $this->showInMenu = true;
            $this->isActive = true;
            $this->isFeatured = false;
            $this->sortOrder = '0';
            $this->attributeValues = [];
            $this->packageSelected = [];
            $this->packageQuantities = [];
            $this->existingImages = [];
        }

        $this->showForm = true;
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->resetValidation();
        $this->reset(['imageUpload']);
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:200',
            'slug' => 'required|string|max:200|regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/|unique:products,slug,'.($this->editingId ?? 'NULL').',id',
            'type' => 'required|in:'.implode(',', array_keys(Product::TYPES)),
            'category_id' => 'nullable|exists:product_categories,id',
            'sku' => 'nullable|string|max:100|unique:products,sku,'.($this->editingId ?? 'NULL').',id',
            'base_price' => 'nullable|numeric|min:0',
            'sort_order' => 'nullable|integer|min:0',
        ];
    }

    protected $messages = [
        'name.required' => 'نام محصول الزامی است.',
        'slug.required' => 'نامک محصول الزامی است.',
        'slug.regex' => 'نامک فقط می‌تواند شامل حروف کوچک انگلیسی، عدد و خط تیره باشد.',
        'slug.unique' => 'این نامک قبلاً برای یک محصول استفاده شده است.',
        'sku.unique' => 'کد کالا قبلاً ثبت شده است.',
        'base_price.numeric' => 'قیمت پایه باید عدد باشد.',
    ];

    public function updatedImageUpload(): void
    {
        if (! $this->imageUpload) {
            return;
        }

        $this->validateOnly('imageUpload', [
            'imageUpload' => 'required|file|image|max:4096',
        ]);

        $path = $this->imageUpload->store('products/temp', 'public');

        $this->newImages[] = [
            'path' => $path,
            'name' => $this->imageUpload->getClientOriginalName(),
            'is_primary' => empty($this->newImages),
        ];

        $this->imageUpload = null;
    }

    public function removeNewImage(int $index): void
    {
        $image = $this->newImages[$index] ?? null;

        if ($image && isset($image['path']) && Storage::disk('public')->exists($image['path'])) {
            Storage::disk('public')->delete($image['path']);
        }

        unset($this->newImages[$index]);
        $this->newImages = array_values($this->newImages);
    }

    public function toggleImageExisting(int $imageId): void
    {
        $this->imagesToDelete = array_values(array_filter(
            $this->imagesToDelete,
            fn ($id) => $id !== $imageId
        ));

        if (in_array($imageId, $this->imagesToDelete, true)) {
            return;
        }

        $this->imagesToDelete[] = $imageId;
    }

    public function saveProduct(ProductCatalogService $catalog): void
    {
        $this->validate();

        try {
            $images = [];

            foreach ($this->newImages as $newImage) {
                $images[] = [
                    'path' => $newImage['path'],
                    'alt' => $newImage['name'],
                    'is_primary' => empty($images),
                ];
            }

            foreach ($this->existingImages as $img) {
                if (in_array($img['id'], $this->imagesToDelete, true)) {
                    continue;
                }

                $images[] = [
                    'path' => $img['path'],
                    'alt' => $img['alt'],
                    'is_primary' => $img['is_primary'],
                ];
            }

            if ($this->editingId) {
                $product = $catalog->updateProduct(Product::findOrFail($this->editingId), [
                    'category_id' => $this->categoryId,
                    'type' => $this->type,
                    'sku' => $this->sku ?: null,
                    'name' => $this->name,
                    'slug' => $this->slug,
                    'short_description' => $this->shortDescription,
                    'description' => $this->description,
                    'specifications' => trim($this->specifications) === '' ? [] : json_decode($this->specifications, true) ?? [],
                    'base_price' => $this->basePrice,
                    'price_type' => $this->priceType,
                    'menu_title' => $this->menuTitle ?: null,
                    'show_in_menu' => $this->showInMenu,
                    'calculator_type' => $this->calculatorType,
                    'is_active' => $this->isActive,
                    'is_featured' => $this->isFeatured,
                    'sort_order' => (int) $this->sortOrder,
                ], $this->attributeValues, $images);

                ActivityLogger::log('update', 'ویرایش محصول: '.$this->name, 'catalog', $product);
                session()->flash('success', 'محصول بروزرسانی شد.');
                $catalog->syncPackages($product, $this->packageSelected);
            } else {
                $product = $catalog->createProduct([
                    'category_id' => $this->categoryId,
                    'type' => $this->type,
                    'sku' => $this->sku ?: null,
                    'name' => $this->name,
                    'slug' => $this->slug,
                    'short_description' => $this->shortDescription,
                    'description' => $this->description,
                    'specifications' => trim($this->specifications) === '' ? [] : json_decode($this->specifications, true) ?? [],
                    'base_price' => $this->basePrice,
                    'price_type' => $this->priceType,
                    'menu_title' => $this->menuTitle ?: null,
                    'show_in_menu' => $this->showInMenu,
                    'calculator_type' => $this->calculatorType,
                    'is_active' => $this->isActive,
                    'is_featured' => $this->isFeatured,
                    'sort_order' => (int) $this->sortOrder,
                ], $this->attributeValues, $images);

                ActivityLogger::log('create', 'ایجاد محصول: '.$this->name, 'catalog', $product);
                session()->flash('success', 'محصول جدید ایجاد شد.');
            }

            $catalog->syncPackages($product, $this->packageSelected);

            $this->closeForm();
            $this->loadProducts();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره محصول: '.$e->getMessage());
        }
    }

    public function toggleProduct(ProductCatalogService $catalog, int $productId): void
    {
        $product = Product::findOrFail($productId);
        $catalog->toggleProduct($product);
        ActivityLogger::log('update', 'تغییر وضعیت محصول: '.$product->name.' -> '.($product->fresh()->is_active ? 'فعال' : 'غیرفعال'), 'catalog', $product);
        session()->flash('success', 'وضعیت محصول تغییر کرد.');
        $this->loadProducts();
    }

    public function deleteProduct(ProductCatalogService $catalog, int $productId): void
    {
        $product = Product::findOrFail($productId);
        $name = $product->name;
        $catalog->deleteProduct($product);
        ActivityLogger::log('delete', 'حذف محصول: '.$name, 'catalog');
        session()->flash('success', 'محصول حذف شد.');
        $this->loadProducts();
    }

    public function render()
    {
        return view('livewire.admin.catalog.product-list', [
            'types' => Product::TYPES,
            'products' => $this->productsQuery()->paginate(15),
        ])->layout('admin.layouts.master');
    }
}

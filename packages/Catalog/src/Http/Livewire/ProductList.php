<?php

namespace Packages\Catalog\Http\Livewire;

use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductAttribute;
use Packages\Catalog\Models\ProductCategory;
use Packages\Catalog\Models\ProductPackage;
use Packages\Catalog\Models\TaxRate;
use Packages\Education\Services\EducationCatalog;
use App\Services\ActivityLogger;
use App\Services\Content\RahkaranPageContent;
use Packages\Articles\Services\HtmlSanitizer;
use Packages\Catalog\Services\ProductCatalogService;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ProductList extends Component
{
    use WithFileUploads;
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

    public string $nameEn = '';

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

    public ?int $taxRateId = null;

    public string $educationSubjectType = '';

    public string $educationSubjectId = '';

    public string $menuTitle = '';

    public bool $showInMenu = true;

    public bool $isActive = true;

    public string $publishStatus = Product::PUBLISH_PUBLISHED;

    public bool $isFeatured = false;

    public string $sortOrder = '0';

    public string $ctaLabel = '';

    public string $contactPhone = '';

    public string $metaTitle = '';

    public string $metaDescription = '';

    public $heroUpload = null;

    public bool $removeHero = false;

    public ?string $existingHeroUrl = null;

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
            $this->nameEn = $product->name_en ?? '';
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
            $this->taxRateId = $product->tax_rate_id ? (int) $product->tax_rate_id : null;
            $this->educationSubjectType = (string) ($product->education_subject_type ?? '');
            $this->educationSubjectId = $product->education_subject_id ? (string) $product->education_subject_id : '';
            $this->menuTitle = $product->menu_title ?? '';
            $this->showInMenu = (bool) $product->show_in_menu;
            $this->isActive = (bool) $product->is_active;
            $this->publishStatus = $product->publish_status ?: Product::PUBLISH_PUBLISHED;
            $this->isFeatured = (bool) $product->is_featured;
            $this->sortOrder = (string) $product->sort_order;
            $this->ctaLabel = $product->cta_label ?? '';
            $this->contactPhone = $product->contact_phone ?? '';
            $this->metaTitle = $product->meta_title ?? '';
            $this->metaDescription = $product->meta_description ?? '';
            $this->existingHeroUrl = $product->heroImageUrl();
            $this->removeHero = false;
            $this->heroUpload = null;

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
            $this->nameEn = '';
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
            $this->taxRateId = null;
            $this->educationSubjectType = '';
            $this->educationSubjectId = '';
            $this->menuTitle = '';
            $this->showInMenu = true;
            $this->isActive = true;
            $this->publishStatus = Product::PUBLISH_PUBLISHED;
            $this->isFeatured = false;
            $this->sortOrder = '0';
            $this->ctaLabel = '';
            $this->contactPhone = '';
            $this->metaTitle = '';
            $this->metaDescription = '';
            $this->existingHeroUrl = null;
            $this->removeHero = false;
            $this->heroUpload = null;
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

    public function updatedCalculatorType(string $value): void
    {
        if ($value === Product::CALCULATOR_INQUIRY) {
            $this->priceType = Product::PRICE_INQUIRY;
            $this->basePrice = 0;
        }

        if ($value === Product::CALCULATOR_FIXED) {
            $this->priceType = Product::PRICE_FIXED;
        }
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:200',
            'nameEn' => 'nullable|string|max:200',
            'slug' => 'required|string|max:200|regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/|unique:products,slug,'.($this->editingId ?? 'NULL').',id',
            'type' => 'required|in:'.implode(',', array_keys(Product::TYPES)),
            'categoryId' => 'nullable|exists:product_categories,id',
            'sku' => 'nullable|string|max:100|unique:products,sku,'.($this->editingId ?? 'NULL').',id',
            'basePrice' => 'nullable|numeric|min:0',
            'priceType' => 'required|in:'.implode(',', array_keys(Product::PRICE_TYPES)),
            'calculatorType' => 'required|in:'.implode(',', array_keys(Product::CALCULATOR_TYPES)),
            'taxRateId' => 'nullable|exists:tax_rates,id',
            'educationSubjectType' => 'nullable|in:video,chapter,module,course,bundle',
            'educationSubjectId' => 'nullable|integer|min:1',
            'publishStatus' => 'required|in:'.implode(',', array_keys(Product::PUBLISH_STATUSES)),
            'ctaLabel' => 'nullable|string|max:120',
            'contactPhone' => 'nullable|string|max:40',
            'metaTitle' => 'nullable|string|max:200',
            'metaDescription' => 'nullable|string|max:500',
            'sortOrder' => 'nullable|integer|min:0',
            'heroUpload' => 'nullable|image|max:4096',
        ];
    }

    protected $messages = [
        'name.required' => 'نام محصول الزامی است.',
        'slug.required' => 'نامک محصول الزامی است.',
        'slug.regex' => 'نامک فقط می‌تواند شامل حروف کوچک انگلیسی، عدد و خط تیره باشد.',
        'slug.unique' => 'این نامک قبلاً برای یک محصول استفاده شده است.',
        'sku.unique' => 'کد کالا قبلاً ثبت شده است.',
        'basePrice.numeric' => 'قیمت پایه باید عدد باشد.',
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

    private function descriptionForStorage(): string
    {
        $html = app(HtmlSanitizer::class)->sanitize($this->description);
        $plain = trim(html_entity_decode(strip_tags(str_replace('&nbsp;', ' ', $html))));

        return $plain === '' ? '' : $html;
    }

    public function saveProduct(ProductCatalogService $catalog, RahkaranPageContent $rahkaranContent): void
    {
        $this->validate();

        if ($this->calculatorType === Product::CALCULATOR_INQUIRY) {
            $this->priceType = Product::PRICE_INQUIRY;
            $this->basePrice = 0;
        }

        if ($this->calculatorType === Product::CALCULATOR_FIXED) {
            $this->priceType = Product::PRICE_FIXED;
            if ($this->basePrice <= 0) {
                $this->addError('basePrice', 'برای خرید مستقیم، قیمت پایه باید بیشتر از صفر باشد.');

                return;
            }
            if (! $this->taxRateId) {
                $this->addError('taxRateId', 'نرخ مالیات این محصول را انتخاب کنید.');

                return;
            }
            $linked = $this->educationSubjectType !== '' || $this->educationSubjectId !== '';
            if ($linked && ($this->educationSubjectType === '' || $this->educationSubjectId === '')) {
                $this->addError('educationSubjectId', 'برای اتصال آموزش، هم نوع و هم شناسه محتوا لازم است.');

                return;
            }
            if ($linked && ! app(EducationCatalog::class)->find($this->educationSubjectType, (int) $this->educationSubjectId)) {
                $this->addError('educationSubjectId', 'محتوای آموزشی با این شناسه پیدا نشد.');

                return;
            }
        }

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

            $payload = [
                'category_id' => $this->categoryId,
                'type' => $this->type,
                'sku' => $this->sku ?: null,
                'name' => $this->name,
                'name_en' => $this->nameEn ?: null,
                'slug' => $this->slug,
                'short_description' => $this->shortDescription,
                'description' => $this->descriptionForStorage(),
                'specifications' => trim($this->specifications) === '' ? [] : json_decode($this->specifications, true) ?? [],
                'base_price' => $this->basePrice,
                'price_type' => $this->priceType,
                'tax_rate_id' => $this->calculatorType === Product::CALCULATOR_FIXED ? $this->taxRateId : null,
                'education_subject_type' => $this->calculatorType === Product::CALCULATOR_FIXED && $this->educationSubjectType !== ''
                    ? $this->educationSubjectType
                    : null,
                'education_subject_id' => $this->calculatorType === Product::CALCULATOR_FIXED && $this->educationSubjectId !== ''
                    ? (int) $this->educationSubjectId
                    : null,
                'menu_title' => $this->menuTitle ?: null,
                'show_in_menu' => $this->showInMenu,
                'calculator_type' => $this->calculatorType,
                'is_active' => $this->isActive,
                'publish_status' => $this->publishStatus,
                'is_featured' => $this->isFeatured,
                'sort_order' => (int) $this->sortOrder,
                'cta_label' => $this->ctaLabel ?: null,
                'contact_phone' => $this->contactPhone ?: null,
                'meta_title' => $this->metaTitle ?: null,
                'meta_description' => $this->metaDescription ?: null,
            ];

            if ($this->editingId) {
                $existing = Product::findOrFail($this->editingId);
                $payload['hero_image'] = $this->resolveHeroPath($existing->hero_image);
                $product = $catalog->updateProduct($existing, $payload, $this->attributeValues, $images);

                ActivityLogger::log('update', 'ویرایش محصول: '.$this->name, 'catalog', $product);
                session()->flash('success', 'محصول بروزرسانی شد.');
            } else {
                $payload['hero_image'] = $this->resolveHeroPath(null);
                $product = $catalog->createProduct($payload, $this->attributeValues, $images);

                ActivityLogger::log('create', 'ایجاد محصول: '.$this->name, 'catalog', $product);
                session()->flash('success', 'محصول جدید ایجاد شد.');
            }

            $catalog->syncPackages(
                $product,
                $this->calculatorType === Product::CALCULATOR_FIXED ? [] : $this->packageSelected
            );

            if (isset(Product::LANDING_ROUTES[$product->slug])) {
                $rahkaranContent->flushCache(
                    $product->slug === 'rahkaran-cloud' ? 'cloud' : 'on-premise'
                );
            }

            $this->closeForm();
            $this->loadProducts();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره محصول: '.$e->getMessage());
        }
    }

    private function resolveHeroPath(?string $current): ?string
    {
        if ($this->heroUpload) {
            $path = $this->heroUpload->store('products/rahkaran', 'public');
            if ($current && Storage::disk('public')->exists($current)) {
                Storage::disk('public')->delete($current);
            }

            return $path;
        }

        if ($this->removeHero) {
            if ($current && Storage::disk('public')->exists($current)) {
                Storage::disk('public')->delete($current);
            }

            return null;
        }

        return $current;
    }

    public function toggleProduct(ProductCatalogService $catalog, RahkaranPageContent $rahkaranContent, int $productId): void
    {
        $product = Product::findOrFail($productId);
        $catalog->toggleProduct($product);
        $fresh = $product->fresh();
        if (isset(Product::LANDING_ROUTES[$fresh->slug])) {
            $rahkaranContent->flushCache($fresh->slug === 'rahkaran-cloud' ? 'cloud' : 'on-premise');
        }
        ActivityLogger::log('update', 'تغییر وضعیت محصول: '.$product->name.' -> '.($fresh->is_active ? 'فعال' : 'غیرفعال'), 'catalog', $product);
        session()->flash('success', 'وضعیت محصول تغییر کرد.');
        $this->loadProducts();
    }

    public function deleteProduct(ProductCatalogService $catalog, RahkaranPageContent $rahkaranContent, int $productId): void
    {
        $product = Product::findOrFail($productId);
        $name = $product->name;
        $slug = $product->slug;
        $catalog->deleteProduct($product);
        if (isset(Product::LANDING_ROUTES[$slug])) {
            $rahkaranContent->flushCache($slug === 'rahkaran-cloud' ? 'cloud' : 'on-premise');
        }
        ActivityLogger::log('delete', 'حذف محصول: '.$name, 'catalog');
        session()->flash('success', 'محصول حذف شد.');
        $this->loadProducts();
    }

    public function render()
    {
        return view('livewire.admin.catalog.product-list', [
            'types' => Product::TYPES,
            'priceTypes' => Product::PRICE_TYPES,
            'publishStatuses' => Product::PUBLISH_STATUSES,
            'taxRates' => TaxRate::query()->active()->orderBy('name')->get(),
            'products' => $this->productsQuery()->paginate(15),
        ])->layout('admin.layouts.master');
    }
}

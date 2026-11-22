<?php

namespace App\Livewire\Admin\Hardware;

use App\Models\Hardware\HwAttribute;
use App\Models\Hardware\HwBrand;
use App\Models\Hardware\HwProduct;
use App\Services\Hardware\HardwareCategoryService;
use App\Services\Hardware\HardwareProductService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class ProductForm extends Component
{
    use WithFileUploads;

    public ?int $productId = null;

    public string $tab = 'general';

    public string $name = '';

    public string $slug = '';

    public string $sku = '';

    public string $barcode = '';

    public string $shortDescription = '';

    public string $description = '';

    public string $brandId = '';

    public array $categoryIds = [];

    public string $primaryCategoryId = '';

    public string $regularPrice = '0';

    public string $salePrice = '';

    public string $saleStartsAt = '';

    public string $saleEndsAt = '';

    public bool $manageStock = true;

    public string $stockQty = '0';

    public string $stockStatus = HwProduct::STOCK_IN;

    public bool $allowBackorder = false;

    public string $lowStockThreshold = '5';

    public string $publishStatus = HwProduct::PUBLISH_DRAFT;

    public bool $showInShop = true;

    public bool $isFeatured = false;

    public string $metaTitle = '';

    public string $metaDescription = '';

    public string $canonicalUrl = '';

    /** @var array<int, array> */
    public array $attributeRows = [];

    public $gallery = [];

    public string $variationLabel = '';

    public string $variationSku = '';

    public string $variationPrice = '';

    public string $variationSalePrice = '';

    public string $variationStock = '0';

    public function mount(?HwProduct $product = null): void
    {
        if ($product && $product->exists) {
            $this->productId = $product->id;
            $this->fillFrom($product);
        } else {
            $this->attributeRows = [];
        }
    }

    public function saveVariation(HardwareProductService $service): void
    {
        if (! $this->productId) {
            session()->flash('error', 'ابتدا محصول را ذخیره کنید.');

            return;
        }

        $service->saveVariation(HwProduct::findOrFail($this->productId), [
            'label' => $this->variationLabel,
            'sku' => $this->variationSku,
            'price' => $this->variationPrice,
            'sale_price' => $this->variationSalePrice,
            'stock_qty' => $this->variationStock,
            'manage_stock' => true,
            'is_active' => true,
        ], Auth::user());

        $this->reset(['variationLabel', 'variationSku', 'variationPrice', 'variationSalePrice', 'variationStock']);
        session()->flash('success', 'تنوع ذخیره شد.');
    }

    public function deleteVariation(int $id, HardwareProductService $service): void
    {
        $service->deleteVariation(HwProduct::findOrFail($this->productId), $id, Auth::user());
        session()->flash('success', 'تنوع حذف شد.');
    }

    private function fillFrom(HwProduct $product): void
    {
        $product->load(['categories', 'attributeValues', 'images']);
        $this->name = $product->name;
        $this->slug = $product->slug;
        $this->sku = (string) $product->sku;
        $this->barcode = (string) $product->barcode;
        $this->shortDescription = (string) $product->short_description;
        $this->description = (string) $product->description;
        $this->brandId = $product->brand_id ? (string) $product->brand_id : '';
        $this->categoryIds = $product->categories->pluck('id')->map(fn ($v) => (string) $v)->all();
        $this->primaryCategoryId = (string) ($product->categories->firstWhere('pivot.is_primary', true)?->id
            ?? $product->categories->first()?->id
            ?? '');
        $this->regularPrice = (string) $product->regular_price;
        $this->salePrice = $product->sale_price !== null ? (string) $product->sale_price : '';
        $this->saleStartsAt = optional($product->sale_starts_at)?->format('Y-m-d\TH:i') ?? '';
        $this->saleEndsAt = optional($product->sale_ends_at)?->format('Y-m-d\TH:i') ?? '';
        $this->manageStock = $product->manage_stock;
        $this->stockQty = (string) $product->stock_qty;
        $this->stockStatus = $product->stock_status;
        $this->allowBackorder = $product->allow_backorder;
        $this->lowStockThreshold = (string) $product->low_stock_threshold;
        $this->publishStatus = $product->publish_status;
        $this->showInShop = $product->show_in_shop;
        $this->isFeatured = $product->is_featured;
        $this->metaTitle = (string) $product->meta_title;
        $this->metaDescription = (string) $product->meta_description;
        $this->canonicalUrl = (string) $product->canonical_url;
        $this->attributeRows = $product->attributeValues->map(fn ($row) => [
            'attribute_id' => (string) $row->attribute_id,
            'attribute_value_id' => $row->attribute_value_id ? (string) $row->attribute_value_id : '',
            'custom_value' => (string) $row->custom_value,
            'show_on_product' => $row->show_on_product,
            'is_filterable' => $row->is_filterable,
        ])->all();
    }

    public function addAttributeRow(): void
    {
        $this->attributeRows[] = [
            'attribute_id' => '',
            'attribute_value_id' => '',
            'custom_value' => '',
            'show_on_product' => true,
            'is_filterable' => true,
        ];
    }

    public function removeAttributeRow(int $index): void
    {
        unset($this->attributeRows[$index]);
        $this->attributeRows = array_values($this->attributeRows);
    }

    public function save(HardwareProductService $service): void
    {
        $product = $this->productId ? HwProduct::findOrFail($this->productId) : null;

        $saved = $service->save($product, [
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'short_description' => $this->shortDescription,
            'description' => $this->description,
            'brand_id' => $this->brandId !== '' ? (int) $this->brandId : null,
            'category_ids' => $this->categoryIds,
            'primary_category_id' => $this->primaryCategoryId !== '' ? (int) $this->primaryCategoryId : null,
            'regular_price' => $this->regularPrice,
            'sale_price' => $this->salePrice,
            'sale_starts_at' => $this->saleStartsAt,
            'sale_ends_at' => $this->saleEndsAt,
            'manage_stock' => $this->manageStock,
            'stock_qty' => $this->stockQty,
            'stock_status' => $this->stockStatus,
            'allow_backorder' => $this->allowBackorder,
            'low_stock_threshold' => $this->lowStockThreshold,
            'publish_status' => $this->publishStatus,
            'show_in_shop' => $this->showInShop,
            'is_featured' => $this->isFeatured,
            'meta_title' => $this->metaTitle,
            'meta_description' => $this->metaDescription,
            'canonical_url' => $this->canonicalUrl,
            'attributes' => $this->attributeRows,
        ], Auth::user());

        if ($this->gallery) {
            $paths = [];
            foreach ($this->gallery as $file) {
                $paths[] = $file->store('hardware/products', 'public');
            }
            $service->addImages($saved, $paths, Auth::user());
            $this->gallery = [];
        }

        session()->flash('success', 'محصول ذخیره شد.');
        $this->redirect(route('hardware.products.edit', $saved));
    }

    public function makePrimary(int $imageId, HardwareProductService $service): void
    {
        $service->makePrimaryImage(HwProduct::findOrFail($this->productId), $imageId, Auth::user());
    }

    public function deleteImage(int $imageId, HardwareProductService $service): void
    {
        $service->deleteImage(HwProduct::findOrFail($this->productId), $imageId, Auth::user());
    }

    public function reorderImages(array $orderedIds, HardwareProductService $service): void
    {
        $service->reorderImages(HwProduct::findOrFail($this->productId), $orderedIds, Auth::user());
    }

    public function render(HardwareCategoryService $categories)
    {
        $product = $this->productId
            ? HwProduct::with(['images', 'variations'])->find($this->productId)
            : null;

        return view('livewire.admin.hardware.product-form', [
            'product' => $product,
            'brands' => HwBrand::where('is_active', true)->orderBy('name')->get(),
            'categoryTree' => $categories->tree(),
            'attributes' => HwAttribute::with('values')->where('is_active', true)->orderBy('sort_order')->get(),
            'variations' => $product?->variations ?? collect(),
        ])->extends('admin.layouts.master')->section('main');
    }
}

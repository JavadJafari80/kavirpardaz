<?php

namespace Packages\Store\Http\Livewire\Public;

use Packages\Store\Models\StoreAttribute;
use Packages\Store\Models\StoreBrand;
use Packages\Store\Models\StoreCategory;
use Packages\Store\Http\Livewire\Public\Concerns\DispatchesStoreCartUpdates;
use Packages\Store\Services\StoreCartService;
use Packages\Store\Services\StoreCatalogService;
use Livewire\Component;
use Livewire\WithPagination;

class ShopHome extends Component
{
    use DispatchesStoreCartUpdates;
    use WithPagination;

    public string $q = '';

    public string $brandId = '';

    public string $categoryId = '';

    public string $sort = 'newest';

    public string $minPrice = '';

    public string $maxPrice = '';

    public bool $onSale = false;

    public bool $inStock = false;

    public int $perPage = 12;

    public array $attributeValueIds = [];

    protected $queryString = [
        'q', 'brandId', 'categoryId', 'sort', 'minPrice', 'maxPrice', 'onSale', 'inStock', 'perPage',
    ];

    public function updatingQ(): void
    {
        $this->resetPage();
    }

    public function addToCart(int $productId, StoreCartService $carts): void
    {
        $cart = $carts->resolveCart(request());
        $carts->addItem($cart, $productId, 1);
        $this->broadcastStoreCartUpdated();
        session()->flash('success', 'به سبد خرید اضافه شد.');
    }

    public function render(StoreCatalogService $catalog)
    {
        $products = $catalog->paginate([
            'q' => $this->q,
            'brand_id' => $this->brandId,
            'category_id' => $this->categoryId,
            'sort' => $this->sort,
            'min_price' => $this->minPrice,
            'max_price' => $this->maxPrice,
            'on_sale' => $this->onSale,
            'in_stock' => $this->inStock,
            'attribute_value_ids' => $this->attributeValueIds,
        ], $this->perPage);

        return view('livewire.public.shop.shop-home', [
            'products' => $products,
            'brands' => StoreBrand::where('is_active', true)->orderBy('name')->get(),
            'categories' => StoreCategory::where('is_active', true)->whereNull('parent_id')->with('children')->orderBy('sort_order')->get(),
            'filterAttributes' => StoreAttribute::with('values')->where('is_active', true)->where('is_filterable', true)->orderBy('sort_order')->get(),
        ])->layout('layouts.public');
    }
}

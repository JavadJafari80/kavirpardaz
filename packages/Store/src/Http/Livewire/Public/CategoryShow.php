<?php

namespace Packages\Store\Http\Livewire\Public;

use Packages\Store\Http\Livewire\Public\Concerns\DispatchesStoreCartUpdates;
use Packages\Store\Models\StoreCategory;
use Packages\Store\Services\StoreCartService;
use Packages\Store\Services\StoreCatalogService;
use Livewire\Component;
use Livewire\WithPagination;

class CategoryShow extends Component
{
    use DispatchesStoreCartUpdates;
    use WithPagination;

    public StoreCategory $category;

    public string $sort = 'newest';

    public function mount(string $slug): void
    {
        $this->category = StoreCategory::where('slug', $slug)->where('is_active', true)->firstOrFail();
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
        return view('livewire.public.shop.category-show', [
            'products' => $catalog->paginate([
                'category_id' => $this->category->id,
                'sort' => $this->sort,
            ]),
        ])->layout('layouts.public');
    }
}

<?php

namespace App\Livewire\Public\Shop;

use App\Livewire\Public\Shop\Concerns\DispatchesStoreCartUpdates;
use App\Models\Store\StoreBrand;
use App\Services\Store\StoreCartService;
use App\Services\Store\StoreCatalogService;
use Livewire\Component;
use Livewire\WithPagination;

class BrandShow extends Component
{
    use DispatchesStoreCartUpdates;
    use WithPagination;

    public StoreBrand $brand;

    public string $sort = 'newest';

    public function mount(string $slug): void
    {
        $this->brand = StoreBrand::where('slug', $slug)->where('is_active', true)->firstOrFail();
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
        return view('livewire.public.shop.brand-show', [
            'products' => $catalog->paginate([
                'brand_id' => $this->brand->id,
                'sort' => $this->sort,
            ]),
        ])->layout('layouts.public');
    }
}

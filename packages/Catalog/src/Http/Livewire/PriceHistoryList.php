<?php

namespace Packages\Catalog\Http\Livewire;

use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductPrice;
use Livewire\Component;

class PriceHistoryList extends Component
{
    public $products = [];

    public $history = [];

    public int $productFilter = 0;

    public function mount(): void
    {
        $this->products = Product::orderBy('name')->get();
        $this->loadHistory();
    }

    public function updatedProductFilter(): void
    {
        $this->loadHistory();
    }

    public function loadHistory(): void
    {
        $query = ProductPrice::with(['product', 'priceList']);

        if ($this->productFilter) {
            $query->where('product_id', $this->productFilter);
        }

        $this->history = $query->orderBy('effective_from', 'desc')->limit(200)->get();
    }

    public function render()
    {
        return view('livewire.admin.catalog.price-history-list')
            ->layout('admin.layouts.master');
    }
}

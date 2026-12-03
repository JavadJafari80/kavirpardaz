<?php

namespace Packages\Marketing\Http\Livewire\Admin;

use Packages\Catalog\Models\Product;
use Packages\Marketing\Models\ProductCommissionRate;
use Packages\Marketing\Services\CommissionRateService;
use Livewire\Component;
use Livewire\WithPagination;

class ProductRates extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $editingProductId = null;

    public string $rate_percent = '';

    public bool $is_active = true;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function edit(int $productId): void
    {
        $product = Product::query()->findOrFail($productId);
        $rate = ProductCommissionRate::query()->where('product_id', $product->id)->first();
        $this->editingProductId = $product->id;
        $this->rate_percent = (string) ($rate->rate_percent ?? '');
        $this->is_active = $rate ? (bool) $rate->is_active : true;
    }

    public function save(CommissionRateService $rates): void
    {
        $this->validate([
            'editingProductId' => 'required|exists:products,id',
            'rate_percent' => 'required|numeric|min:0|max:100',
        ]);

        $product = Product::query()->findOrFail($this->editingProductId);
        $rates->setProductRate($product, $this->rate_percent, auth()->user(), $this->is_active);

        $this->reset(['editingProductId', 'rate_percent']);
        session()->flash('success', 'نرخ پایه محصول ذخیره شد.');
    }

    public function render()
    {
        $products = Product::query()
            ->where('is_active', true)
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('name')
            ->paginate(20);

        $rates = ProductCommissionRate::query()
            ->whereIn('product_id', $products->pluck('id'))
            ->get()
            ->keyBy('product_id');

        return view('livewire.admin.marketer.product-rates', [
            'products' => $products,
            'rates' => $rates,
        ])->layout('admin.layouts.master');
    }
}
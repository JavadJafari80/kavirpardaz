<?php

namespace Packages\Store\Http\Livewire\Admin;

use Packages\Store\Models\StoreBrand;
use Packages\Store\Models\StoreCategory;
use Packages\Store\Models\StoreProduct;
use Packages\Store\Services\StoreProductService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductList extends Component
{
    use WithPagination;

    public string $search = '';

    public string $brandId = '';

    public string $categoryId = '';

    public string $stock = '';

    public string $publish = '';

    public bool $onSale = false;

    public array $selected = [];

    protected $queryString = ['search', 'brandId', 'categoryId', 'stock', 'publish', 'onSale'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id, StoreProductService $service): void
    {
        $service->delete(StoreProduct::findOrFail($id), Auth::user());
        session()->flash('success', 'محصول حذف/آرشیو شد.');
    }

    public function duplicate(int $id, StoreProductService $service): void
    {
        $copy = $service->duplicate(StoreProduct::findOrFail($id), Auth::user());
        session()->flash('success', 'کپی محصول ساخته شد.');
        $this->redirect(route('store.products.edit', $copy));
    }

    public function bulkDisable(): void
    {
        StoreProduct::whereIn('id', $this->selected)->update([
            'publish_status' => StoreProduct::PUBLISH_DISABLED,
            'show_in_shop' => false,
        ]);
        $this->selected = [];
        session()->flash('success', 'محصولات انتخاب‌شده غیرفعال شدند.');
    }

    public function bulkDelete(StoreProductService $service): void
    {
        foreach (StoreProduct::whereIn('id', $this->selected)->get() as $product) {
            $service->delete($product, Auth::user());
        }
        $this->selected = [];
        session()->flash('success', 'حذف گروهی انجام شد.');
    }

    public function exportCsv(): StreamedResponse
    {
        $rows = $this->baseQuery()->with(['brand', 'categories'])->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'name', 'sku', 'brand', 'price', 'sale', 'stock', 'status']);
            foreach ($rows as $p) {
                fputcsv($out, [
                    $p->id, $p->name, $p->sku, $p->brand?->name,
                    $p->regular_price, $p->sale_price, $p->stock_qty, $p->publish_status,
                ]);
            }
            fclose($out);
        }, 'store-products.csv');
    }

    private function baseQuery()
    {
        return StoreProduct::query()
            ->when($this->search !== '', fn ($q) => $q->where(function ($qq) {
                $qq->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('sku', 'like', '%'.$this->search.'%');
            }))
            ->when($this->brandId !== '', fn ($q) => $q->where('brand_id', (int) $this->brandId))
            ->when($this->categoryId !== '', fn ($q) => $q->whereHas('categories', fn ($c) => $c->where('store_categories.id', (int) $this->categoryId)))
            ->when($this->publish !== '', fn ($q) => $q->where('publish_status', $this->publish))
            ->when($this->stock === 'in', fn ($q) => $q->where('stock_qty', '>', 0))
            ->when($this->stock === 'out', fn ($q) => $q->where('stock_qty', '<=', 0))
            ->when($this->onSale, fn ($q) => $q->whereNotNull('sale_price'))
            ->orderByDesc('id');
    }

    public function render()
    {
        return view('livewire.admin.store.product-list', [
            'products' => $this->baseQuery()->with(['brand', 'primaryImage', 'categories'])->paginate(20),
            'brands' => StoreBrand::orderBy('name')->get(),
            'categories' => StoreCategory::orderBy('name')->get(),
        ])->layout('admin.layouts.master');
    }
}

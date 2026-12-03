<?php

namespace Packages\Store\Http\Livewire\Admin;

use Packages\Store\Models\StoreInventoryMovement;
use Packages\Store\Models\StoreInventoryStock;
use Packages\Store\Models\StoreProduct;
use Packages\Store\Services\StoreAccessService;
use Packages\Store\Services\StoreInventoryService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class InventoryManager extends Component
{
    use WithPagination;

    public string $productId = '';

    public string $qty = '0';

    public string $mode = 'set';

    public function save(StoreInventoryService $inventory, StoreAccessService $access): void
    {
        $access->assertCanAccess(Auth::user(), 'admin/store/inventory');
        $product = StoreProduct::findOrFail((int) $this->productId);

        if ($this->mode === 'receive') {
            $inventory->receive($product, (int) $this->qty, Auth::id(), 'ورود انبار از پنل');
        } else {
            $inventory->syncProductQty($product, (int) $this->qty, Auth::id(), 'تنظیم موجودی از پنل');
        }

        session()->flash('success', 'موجودی به‌روز شد.');
        $this->reset(['productId', 'qty']);
        $this->mode = 'set';
    }

    public function render()
    {
        return view('livewire.admin.store.inventory-manager', [
            'stocks' => StoreInventoryStock::with('product')->orderByDesc('updated_at')->paginate(20),
            'movements' => StoreInventoryMovement::with('product')->latest()->limit(20)->get(),
            'products' => StoreProduct::orderBy('name')->get(['id', 'name', 'sku', 'stock_qty']),
            'lowStock' => StoreProduct::where('manage_stock', true)->whereColumn('stock_qty', '<=', 'low_stock_threshold')->get(),
        ])->layout('admin.layouts.master');
    }
}

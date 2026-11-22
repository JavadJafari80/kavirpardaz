<?php

namespace App\Livewire\Admin\Hardware;

use App\Models\Hardware\HwInventoryMovement;
use App\Models\Hardware\HwInventoryStock;
use App\Models\Hardware\HwProduct;
use App\Services\Hardware\HardwareAccessService;
use App\Services\Hardware\HardwareInventoryService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class InventoryManager extends Component
{
    use WithPagination;

    public string $productId = '';

    public string $qty = '0';

    public string $mode = 'set';

    public function save(HardwareInventoryService $inventory, HardwareAccessService $access): void
    {
        $access->assertCanAccess(Auth::user(), 'admin/hardware/inventory');
        $product = HwProduct::findOrFail((int) $this->productId);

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
        return view('livewire.admin.hardware.inventory-manager', [
            'stocks' => HwInventoryStock::with('product')->orderByDesc('updated_at')->paginate(20),
            'movements' => HwInventoryMovement::with('product')->latest()->limit(20)->get(),
            'products' => HwProduct::orderBy('name')->get(['id', 'name', 'sku', 'stock_qty']),
            'lowStock' => HwProduct::where('manage_stock', true)->whereColumn('stock_qty', '<=', 'low_stock_threshold')->get(),
        ])->extends('admin.layouts.master')->section('main');
    }
}

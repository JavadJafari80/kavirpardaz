<?php

namespace Packages\Store\Http\Livewire\Admin;

use Packages\Store\Models\StoreShippingMethod;
use Packages\Store\Services\StoreAccessService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ShippingMethodManager extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $code = '';

    public string $type = 'courier';

    public string $basePrice = '0';

    public string $pricePerKg = '0';

    public bool $isActive = true;

    public function openForm(?int $id = null): void
    {
        $this->editingId = $id;
        if ($id) {
            $m = StoreShippingMethod::findOrFail($id);
            $this->name = $m->name;
            $this->code = $m->code;
            $this->type = $m->type;
            $this->basePrice = (string) $m->base_price;
            $this->pricePerKg = (string) $m->price_per_kg;
            $this->isActive = $m->is_active;
        } else {
            $this->reset(['name', 'code', 'basePrice', 'pricePerKg']);
            $this->type = 'courier';
            $this->isActive = true;
        }
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
    }

    public function save(StoreAccessService $access): void
    {
        $access->assertCanAccess(Auth::user(), 'admin/store/shipping-methods');
        $payload = [
            'name' => $this->name,
            'code' => $this->code,
            'type' => $this->type,
            'base_price' => (float) $this->basePrice,
            'price_per_kg' => (float) $this->pricePerKg,
            'is_active' => $this->isActive,
        ];

        if ($this->editingId) {
            StoreShippingMethod::findOrFail($this->editingId)->update($payload);
        } else {
            StoreShippingMethod::create($payload);
        }

        session()->flash('success', 'روش ارسال ذخیره شد.');
        $this->closeForm();
    }

    public function delete(int $id, StoreAccessService $access): void
    {
        $access->assertCanAccess(Auth::user(), 'admin/store/shipping-methods');
        StoreShippingMethod::findOrFail($id)->delete();
    }

    public function render()
    {
        return view('livewire.admin.store.shipping-method-manager', [
            'methods' => StoreShippingMethod::orderBy('sort_order')->get(),
        ])->layout('admin.layouts.master');
    }
}

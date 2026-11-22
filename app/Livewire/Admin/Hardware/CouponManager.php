<?php

namespace App\Livewire\Admin\Hardware;

use App\Models\Hardware\HwCoupon;
use App\Services\Hardware\HardwareAccessService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class CouponManager extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $code = '';

    public string $type = 'percent';

    public string $value = '0';

    public string $minOrderAmount = '';

    public string $maxDiscountAmount = '';

    public string $usageLimit = '';

    public bool $isActive = true;

    public string $startsAt = '';

    public string $endsAt = '';

    public function openForm(?int $id = null): void
    {
        $this->editingId = $id;
        if ($id) {
            $c = HwCoupon::findOrFail($id);
            $this->code = $c->code;
            $this->type = $c->type;
            $this->value = (string) $c->value;
            $this->minOrderAmount = $c->min_order_amount !== null ? (string) $c->min_order_amount : '';
            $this->maxDiscountAmount = $c->max_discount_amount !== null ? (string) $c->max_discount_amount : '';
            $this->usageLimit = $c->usage_limit !== null ? (string) $c->usage_limit : '';
            $this->isActive = $c->is_active;
            $this->startsAt = optional($c->starts_at)?->format('Y-m-d\TH:i') ?? '';
            $this->endsAt = optional($c->ends_at)?->format('Y-m-d\TH:i') ?? '';
        } else {
            $this->reset(['code', 'value', 'minOrderAmount', 'maxDiscountAmount', 'usageLimit', 'startsAt', 'endsAt']);
            $this->type = 'percent';
            $this->isActive = true;
        }
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
    }

    public function save(HardwareAccessService $access): void
    {
        $access->assertCanAccess(Auth::user(), 'admin/hardware/coupons');
        $payload = [
            'code' => strtoupper(trim($this->code)),
            'type' => $this->type,
            'value' => (float) $this->value,
            'min_order_amount' => $this->minOrderAmount !== '' ? (float) $this->minOrderAmount : null,
            'max_discount_amount' => $this->maxDiscountAmount !== '' ? (float) $this->maxDiscountAmount : null,
            'usage_limit' => $this->usageLimit !== '' ? (int) $this->usageLimit : null,
            'is_active' => $this->isActive,
            'starts_at' => $this->startsAt ?: null,
            'ends_at' => $this->endsAt ?: null,
        ];

        if ($this->editingId) {
            HwCoupon::findOrFail($this->editingId)->update($payload);
        } else {
            HwCoupon::create($payload);
        }

        session()->flash('success', 'کوپن ذخیره شد.');
        $this->closeForm();
    }

    public function delete(int $id, HardwareAccessService $access): void
    {
        $access->assertCanAccess(Auth::user(), 'admin/hardware/coupons');
        HwCoupon::findOrFail($id)->delete();
        session()->flash('success', 'کوپن حذف شد.');
    }

    public function render()
    {
        return view('livewire.admin.hardware.coupon-manager', [
            'coupons' => HwCoupon::latest()->get(),
        ])->extends('admin.layouts.master')->section('main');
    }
}

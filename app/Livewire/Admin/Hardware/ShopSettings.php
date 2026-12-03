<?php

namespace App\Livewire\Admin\Hardware;

use Packages\Settings\Helpers\SettingsHelper;
use App\Services\Hardware\HardwareAccessService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ShopSettings extends Component
{
    public string $shopTitle = 'فروشگاه سخت‌افزار';

    public string $supportPhone = '';

    public string $freeShippingMin = '';

    public string $reservationTtl = '30';

    public function mount(): void
    {
        $this->shopTitle = (string) SettingsHelper::get('hardware_shop_title', 'فروشگاه سخت‌افزار');
        $this->supportPhone = (string) SettingsHelper::get('hardware_support_phone', '');
        $this->freeShippingMin = (string) SettingsHelper::get('hardware_free_shipping_min', '');
        $this->reservationTtl = (string) SettingsHelper::get('hardware_reservation_ttl', '30');
    }

    public function save(HardwareAccessService $access): void
    {
        $access->assertCanAccess(Auth::user(), 'admin/hardware/settings');
        SettingsHelper::set('hardware_shop_title', $this->shopTitle);
        SettingsHelper::set('hardware_support_phone', $this->supportPhone);
        SettingsHelper::set('hardware_free_shipping_min', $this->freeShippingMin);
        SettingsHelper::set('hardware_reservation_ttl', $this->reservationTtl);
        session()->flash('success', 'تنظیمات فروشگاه ذخیره شد.');
    }

    public function render()
    {
        return view('livewire.admin.hardware.shop-settings')
            ->extends('admin.layouts.master')->section('main');
    }
}

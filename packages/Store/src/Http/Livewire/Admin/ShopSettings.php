<?php

namespace Packages\Store\Http\Livewire\Admin;

use Packages\Settings\Helpers\SettingsHelper;
use Packages\Store\Services\StoreAccessService;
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
        $this->shopTitle = (string) SettingsHelper::get('store_shop_title', 'فروشگاه سخت‌افزار');
        $this->supportPhone = (string) SettingsHelper::get('store_support_phone', '');
        $this->freeShippingMin = (string) SettingsHelper::get('store_free_shipping_min', '');
        $this->reservationTtl = (string) SettingsHelper::get('store_reservation_ttl', '30');
    }

    public function save(StoreAccessService $access): void
    {
        $access->assertCanAccess(Auth::user(), 'admin/store/settings');
        SettingsHelper::set('store_shop_title', $this->shopTitle);
        SettingsHelper::set('store_support_phone', $this->supportPhone);
        SettingsHelper::set('store_free_shipping_min', $this->freeShippingMin);
        SettingsHelper::set('store_reservation_ttl', $this->reservationTtl);
        session()->flash('success', 'تنظیمات فروشگاه ذخیره شد.');
    }

    public function render()
    {
        return view('livewire.admin.store.shop-settings')
            ->layout('admin.layouts.master');
    }
}

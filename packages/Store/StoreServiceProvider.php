<?php

namespace Packages\Store;

use App\Modules\ModuleServiceProvider;
use Livewire\Livewire;
use Packages\Store\Console\ReleaseExpiredStoreReservations;
use Packages\Store\Http\Livewire\Admin\AttributeList;
use Packages\Store\Http\Livewire\Admin\BrandList;
use Packages\Store\Http\Livewire\Admin\CategoryList;
use Packages\Store\Http\Livewire\Admin\CouponManager;
use Packages\Store\Http\Livewire\Admin\Dashboard;
use Packages\Store\Http\Livewire\Admin\InventoryManager;
use Packages\Store\Http\Livewire\Admin\OrderList;
use Packages\Store\Http\Livewire\Admin\ProductForm;
use Packages\Store\Http\Livewire\Admin\ProductList;
use Packages\Store\Http\Livewire\Admin\ReviewList;
use Packages\Store\Http\Livewire\Admin\ShippingMethodManager;
use Packages\Store\Http\Livewire\Admin\ShopSettings;
use Packages\Store\Http\Livewire\Public\BrandShow;
use Packages\Store\Http\Livewire\Public\CartPage;
use Packages\Store\Http\Livewire\Public\CategoryShow;
use Packages\Store\Http\Livewire\Public\ComparePage;
use Packages\Store\Http\Livewire\Public\HeaderCartIcon;
use Packages\Store\Http\Livewire\Public\PaymentPage;
use Packages\Store\Http\Livewire\Public\PaymentResult;
use Packages\Store\Http\Livewire\Public\ProductShow;
use Packages\Store\Http\Livewire\Public\ShopHome;
use Packages\Store\Http\Livewire\Public\StoreCheckout;

class StoreServiceProvider extends ModuleServiceProvider
{
    public function moduleName(): string
    {
        return 'Store';
    }

    protected function bootModule(): void
    {
        if ($this->resourceEnabled('views')) {
            $views = $this->packagePath().DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views';
            if (is_dir($views)) {
                $this->app['view']->addLocation($views);
            }
        }

        if ($this->resourceEnabled('livewire')) {
            Livewire::component('public.shop.shop-home', ShopHome::class);
            Livewire::component('public.shop.cart-page', CartPage::class);
            Livewire::component('public.shop.store-checkout', StoreCheckout::class);
            Livewire::component('public.shop.compare-page', ComparePage::class);
            Livewire::component('public.shop.brand-show', BrandShow::class);
            Livewire::component('public.shop.category-show', CategoryShow::class);
            Livewire::component('public.shop.product-show', ProductShow::class);
            Livewire::component('public.shop.payment-page', PaymentPage::class);
            Livewire::component('public.shop.payment-result', PaymentResult::class);
            Livewire::component('public.shop.header-cart-icon', HeaderCartIcon::class);

            Livewire::component('admin.store.dashboard', Dashboard::class);
            Livewire::component('admin.store.product-list', ProductList::class);
            Livewire::component('admin.store.product-form', ProductForm::class);
            Livewire::component('admin.store.category-list', CategoryList::class);
            Livewire::component('admin.store.attribute-list', AttributeList::class);
            Livewire::component('admin.store.brand-list', BrandList::class);
            Livewire::component('admin.store.order-list', OrderList::class);
            Livewire::component('admin.store.inventory-manager', InventoryManager::class);
            Livewire::component('admin.store.review-list', ReviewList::class);
            Livewire::component('admin.store.coupon-manager', CouponManager::class);
            Livewire::component('admin.store.shipping-method-manager', ShippingMethodManager::class);
            Livewire::component('admin.store.shop-settings', ShopSettings::class);
        }

        if ($this->resourceEnabled('commands')) {
            $this->commands([
                ReleaseExpiredStoreReservations::class,
            ]);
        }
    }
}

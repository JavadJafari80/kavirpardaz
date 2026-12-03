<?php

namespace Packages\Catalog;

use App\Modules\ModuleServiceProvider;
use Livewire\Livewire;
use Packages\Catalog\Http\Livewire\AttributeList;
use Packages\Catalog\Http\Livewire\CategoryList;
use Packages\Catalog\Http\Livewire\DependencyRuleList;
use Packages\Catalog\Http\Livewire\DiscountList;
use Packages\Catalog\Http\Livewire\PackageList;
use Packages\Catalog\Http\Livewire\PriceHistoryList;
use Packages\Catalog\Http\Livewire\PriceListManager;
use Packages\Catalog\Http\Livewire\ProductList;
use Packages\Catalog\Http\Livewire\TaxRateList;

class CatalogServiceProvider extends ModuleServiceProvider
{
    public function moduleName(): string
    {
        return 'Catalog';
    }

    protected function bootModule(): void
    {
        if ($this->resourceEnabled('views')) {
            $views = $this->packagePath().DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views';
            if (is_dir($views)) {
                $this->app['view']->addLocation($views);
            }
        }

        if (! $this->resourceEnabled('livewire')) {
            return;
        }

        Livewire::component('admin.catalog.product-list', ProductList::class);
        Livewire::component('admin.catalog.category-list', CategoryList::class);
        Livewire::component('admin.catalog.attribute-list', AttributeList::class);
        Livewire::component('admin.catalog.package-list', PackageList::class);
        Livewire::component('admin.catalog.dependency-rule-list', DependencyRuleList::class);
        Livewire::component('admin.catalog.price-list-manager', PriceListManager::class);
        Livewire::component('admin.catalog.price-history-list', PriceHistoryList::class);
        Livewire::component('admin.catalog.discount-list', DiscountList::class);
        Livewire::component('admin.catalog.tax-rate-list', TaxRateList::class);
    }
}

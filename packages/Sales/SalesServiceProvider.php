<?php

namespace Packages\Sales;

use App\Modules\ModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Livewire;
use Packages\Sales\Http\Livewire\Admin\OrderDetail;
use Packages\Sales\Http\Livewire\Admin\OrderList;
use Packages\Sales\Http\Livewire\Admin\OrdersTable;
use Packages\Sales\Http\Livewire\Admin\PhoneQuoteCreate;
use Packages\Sales\Http\Livewire\Admin\PhoneQuoteDiscountGate;
use Packages\Sales\Http\Livewire\Admin\PhoneQuoteList;
use Packages\Sales\Http\Livewire\Admin\PhoneQuoteShow;
use Packages\Sales\Http\Livewire\Admin\QuoteDetail;
use Packages\Sales\Http\Livewire\Admin\QuoteList;
use Packages\Sales\Http\Livewire\Admin\QuotesTable;
use Packages\Sales\Http\Livewire\Public\CheckoutForm;
use Packages\Sales\Http\Livewire\Public\FixedProductPurchase;
use Packages\Sales\Models\Order;
use Packages\Sales\Models\Quote;

class SalesServiceProvider extends ModuleServiceProvider
{
    public function moduleName(): string
    {
        return 'Sales';
    }

    protected function bootModule(): void
    {
        Relation::morphMap([
            'App\\Models\\Order' => Order::class,
            'App\\Models\\Quote' => Quote::class,
        ]);

        if ($this->resourceEnabled('views')) {
            $views = $this->packagePath().DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views';
            if (is_dir($views)) {
                $this->app['view']->addLocation($views);
            }
        }

        if (! $this->resourceEnabled('livewire')) {
            return;
        }

        Livewire::component('public.checkout-form', CheckoutForm::class);
        Livewire::component('public.fixed-product-purchase', FixedProductPurchase::class);
        Livewire::component('admin.crm.quote-list', QuoteList::class);
        Livewire::component('admin.crm.quote-detail', QuoteDetail::class);
        Livewire::component('admin.crm.quotes-table', QuotesTable::class);
        Livewire::component('admin.crm.order-list', OrderList::class);
        Livewire::component('admin.crm.order-detail', OrderDetail::class);
        Livewire::component('admin.crm.orders-table', OrdersTable::class);
        Livewire::component('admin.phone-quotes.phone-quote-list', PhoneQuoteList::class);
        Livewire::component('admin.phone-quotes.phone-quote-create', PhoneQuoteCreate::class);
        Livewire::component('admin.phone-quotes.phone-quote-discount-gate', PhoneQuoteDiscountGate::class);
        Livewire::component('admin.phone-quotes.phone-quote-show', PhoneQuoteShow::class);
    }
}

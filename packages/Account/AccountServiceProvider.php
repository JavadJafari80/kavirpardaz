<?php

namespace Packages\Account;

use App\Modules\ModuleServiceProvider;
use Livewire\Livewire;
use Packages\Account\Http\Livewire\ConsultationDetail;
use Packages\Account\Http\Livewire\ConsultationsList;
use Packages\Account\Http\Livewire\Dashboard;
use Packages\Account\Http\Livewire\InvoiceDetail;
use Packages\Account\Http\Livewire\InvoicesList;
use Packages\Account\Http\Livewire\NotificationsCenter;
use Packages\Account\Http\Livewire\OrderDetail;
use Packages\Account\Http\Livewire\OrdersList;
use Packages\Account\Http\Livewire\PaymentsList;
use Packages\Account\Http\Livewire\ProfileForm;
use Packages\Account\Http\Livewire\StoreOrdersList;
use Packages\Account\Http\Livewire\StoreWishlist;
use Packages\Account\Http\Livewire\SupportPage;
use Packages\Account\Http\Livewire\WalletCharge;
use Packages\Account\Http\Livewire\WalletPage;

class AccountServiceProvider extends ModuleServiceProvider
{
    public function moduleName(): string
    {
        return 'Account';
    }

    protected function bootModule(): void
    {
        if (! $this->resourceEnabled('views')) {
            return;
        }

        $views = $this->packagePath().DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views';
        if (is_dir($views)) {
            $this->app['view']->addLocation($views);
        }

        $this->registerLivewireComponents();
    }

    protected function registerLivewireComponents(): void
    {
        $components = [
            Dashboard::class,
            OrdersList::class,
            OrderDetail::class,
            StoreOrdersList::class,
            StoreWishlist::class,
            ConsultationsList::class,
            ConsultationDetail::class,
            PaymentsList::class,
            WalletPage::class,
            WalletCharge::class,
            InvoicesList::class,
            InvoiceDetail::class,
            NotificationsCenter::class,
            ProfileForm::class,
            SupportPage::class,
        ];

        foreach ($components as $class) {
            $name = collect(explode('\\', $class))
                ->map(fn (string $segment) => \Illuminate\Support\Str::kebab($segment))
                ->implode('.');

            Livewire::component($name, $class);
            Livewire::component($class);
        }
    }
}

<?php

namespace Packages\Marketing;

use App\Modules\ModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Livewire;
use Packages\Marketing\Http\Livewire\Admin\ApplicationShow;
use Packages\Marketing\Http\Livewire\Admin\ApplicationsList;
use Packages\Marketing\Http\Livewire\Admin\CommissionsList;
use Packages\Marketing\Http\Livewire\Admin\ContractSettings;
use Packages\Marketing\Http\Livewire\Admin\CustomersList;
use Packages\Marketing\Http\Livewire\Admin\Dashboard as AdminDashboard;
use Packages\Marketing\Http\Livewire\Admin\MarketerRates;
use Packages\Marketing\Http\Livewire\Admin\MarketersList;
use Packages\Marketing\Http\Livewire\Admin\OrderReview;
use Packages\Marketing\Http\Livewire\Admin\OrdersList;
use Packages\Marketing\Http\Livewire\Admin\PayoutsList;
use Packages\Marketing\Http\Livewire\Admin\ProductRates;
use Packages\Marketing\Http\Livewire\Admin\Reports;
use Packages\Marketing\Http\Livewire\Admin\Tables\ApplicationsTable;
use Packages\Marketing\Http\Livewire\Admin\Tables\CommissionsTable;
use Packages\Marketing\Http\Livewire\Admin\Tables\CustomersTable;
use Packages\Marketing\Http\Livewire\Admin\Tables\OrdersTable as AdminOrdersTable;
use Packages\Marketing\Http\Livewire\Admin\Tables\PayoutsTable as AdminPayoutsTable;
use Packages\Marketing\Http\Livewire\Panel\CustomerCreate;
use Packages\Marketing\Http\Livewire\Panel\CustomerShow;
use Packages\Marketing\Http\Livewire\Panel\CustomersIndex;
use Packages\Marketing\Http\Livewire\Panel\Dashboard;
use Packages\Marketing\Http\Livewire\Panel\OrderCreate;
use Packages\Marketing\Http\Livewire\Panel\OrderShow;
use Packages\Marketing\Http\Livewire\Panel\OrdersIndex;
use Packages\Marketing\Http\Livewire\Panel\PayoutsPage;
use Packages\Marketing\Http\Livewire\Panel\ProfilePage;
use Packages\Marketing\Http\Livewire\Panel\Tables\NegotiationsTable;
use Packages\Marketing\Http\Livewire\Panel\Tables\OrdersTable;
use Packages\Marketing\Http\Livewire\Panel\Tables\PayoutsTable;
use Packages\Marketing\Http\Livewire\Panel\Tables\TransactionsTable;
use Packages\Marketing\Http\Livewire\Panel\TransactionsPage;
use Packages\Marketing\Http\Livewire\Panel\WalletPage;
use Packages\Marketing\Http\Livewire\Public\Landing;
use Packages\Marketing\Http\Livewire\Public\Pending;
use Packages\Marketing\Http\Livewire\Public\Register;
use Packages\Marketing\Models\Company;
use Packages\Marketing\Models\CustomerOwnershipTransfer;
use Packages\Marketing\Models\MarketerApplicationNote;
use Packages\Marketing\Models\MarketerCommission;
use Packages\Marketing\Models\MarketerCommissionRate;
use Packages\Marketing\Models\MarketerContract;
use Packages\Marketing\Models\MarketerContractAcceptance;
use Packages\Marketing\Models\MarketerContractTemplate;
use Packages\Marketing\Models\MarketerCustomerActivity;
use Packages\Marketing\Models\MarketerNegotiation;
use Packages\Marketing\Models\MarketerOrder;
use Packages\Marketing\Models\MarketerOrderEvent;
use Packages\Marketing\Models\MarketerPayoutRequest;
use Packages\Marketing\Models\MarketerProfile;
use Packages\Marketing\Models\ProductCommissionRate;

class MarketingServiceProvider extends ModuleServiceProvider
{
    public function moduleName(): string
    {
        return 'Marketing';
    }

    protected function bootModule(): void
    {
        Relation::morphMap([
            'App\\Models\\Company' => Company::class,
            'App\\Models\\CustomerOwnershipTransfer' => CustomerOwnershipTransfer::class,
            'App\\Models\\ProductCommissionRate' => ProductCommissionRate::class,
            'App\\Models\\MarketerApplicationNote' => MarketerApplicationNote::class,
            'App\\Models\\MarketerCommission' => MarketerCommission::class,
            'App\\Models\\MarketerCommissionRate' => MarketerCommissionRate::class,
            'App\\Models\\MarketerContract' => MarketerContract::class,
            'App\\Models\\MarketerContractAcceptance' => MarketerContractAcceptance::class,
            'App\\Models\\MarketerContractTemplate' => MarketerContractTemplate::class,
            'App\\Models\\MarketerCustomerActivity' => MarketerCustomerActivity::class,
            'App\\Models\\MarketerNegotiation' => MarketerNegotiation::class,
            'App\\Models\\MarketerOrder' => MarketerOrder::class,
            'App\\Models\\MarketerOrderEvent' => MarketerOrderEvent::class,
            'App\\Models\\MarketerPayoutRequest' => MarketerPayoutRequest::class,
            'App\\Models\\MarketerProfile' => MarketerProfile::class,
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

        $components = [
            'public.affiliate.landing' => Landing::class,
            'public.affiliate.register' => Register::class,
            'public.affiliate.pending' => Pending::class,
            'marketer.dashboard' => Dashboard::class,
            'marketer.customers-index' => CustomersIndex::class,
            'marketer.customer-create' => CustomerCreate::class,
            'marketer.customer-show' => CustomerShow::class,
            'marketer.orders-index' => OrdersIndex::class,
            'marketer.order-create' => OrderCreate::class,
            'marketer.order-show' => OrderShow::class,
            'marketer.wallet-page' => WalletPage::class,
            'marketer.payouts-page' => PayoutsPage::class,
            'marketer.transactions-page' => TransactionsPage::class,
            'marketer.profile-page' => ProfilePage::class,
            'marketer.tables.orders-table' => OrdersTable::class,
            'marketer.tables.negotiations-table' => NegotiationsTable::class,
            'marketer.tables.payouts-table' => PayoutsTable::class,
            'marketer.tables.transactions-table' => TransactionsTable::class,
            'admin.marketer.dashboard' => AdminDashboard::class,
            'admin.marketer.contract-settings' => ContractSettings::class,
            'admin.marketer.applications-list' => ApplicationsList::class,
            'admin.marketer.application-show' => ApplicationShow::class,
            'admin.marketer.marketers-list' => MarketersList::class,
            'admin.marketer.customers-list' => CustomersList::class,
            'admin.marketer.orders-list' => OrdersList::class,
            'admin.marketer.order-review' => OrderReview::class,
            'admin.marketer.product-rates' => ProductRates::class,
            'admin.marketer.marketer-rates' => MarketerRates::class,
            'admin.marketer.commissions-list' => CommissionsList::class,
            'admin.marketer.payouts-list' => PayoutsList::class,
            'admin.marketer.reports' => Reports::class,
            'admin.marketer.tables.applications-table' => ApplicationsTable::class,
            'admin.marketer.tables.customers-table' => CustomersTable::class,
            'admin.marketer.tables.commissions-table' => CommissionsTable::class,
            'admin.marketer.tables.orders-table' => AdminOrdersTable::class,
            'admin.marketer.tables.payouts-table' => AdminPayoutsTable::class,
        ];

        foreach ($components as $name => $class) {
            Livewire::component($name, $class);
        }
    }
}

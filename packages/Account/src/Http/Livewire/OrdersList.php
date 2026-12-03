<?php

namespace Packages\Account\Http\Livewire;

use App\Services\Account\AccountService;
use Packages\Sales\Models\Order;
use Livewire\Attributes\Title;
use Livewire\WithPagination;

class OrdersList extends AccountPage
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $paymentFilter = '';

    public string $sourceFilter = '';

    // اتصال سفارش مهمان
    public bool $showClaim = false;

    public string $claim_number = '';

    public string $claim_tracking = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function toggleClaim(): void
    {
        $this->showClaim = ! $this->showClaim;
        $this->resetErrorBag('claim');
    }

    public function submitClaim(): void
    {
        $this->resetErrorBag('claim');

        try {
            $order = app(AccountService::class)->claimOrder(
                auth()->user(),
                $this->claim_number,
                $this->claim_tracking
            );

            session()->flash('account_success', 'سفارش '.$order->order_number.' به حساب شما متصل شد.');
            $this->claim_number = '';
            $this->claim_tracking = '';
            $this->showClaim = false;
        } catch (\Illuminate\Validation\ValidationException $e) {
            foreach ($e->errors() as $messages) {
                $this->addError('claim', $messages[0]);
            }
        }
    }

    #[Title('سفارش‌های من | پنل کاربری')]
    public function render()
    {
        $query = app(AccountService::class)->ordersQueryFor(auth()->user())
            ->with(['items', 'payments']);

        if ($this->search !== '') {
            $term = $this->search;
            $query->where(fn ($q) => $q->where('order_number', 'like', "%{$term}%"));
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->paymentFilter !== '') {
            $query->where('payment_status', $this->paymentFilter);
        }

        if ($this->sourceFilter !== '') {
            $query->where('source', $this->sourceFilter);
        }

        return view('livewire.account.orders-list', [
            'orders' => $query->orderByDesc('created_at')->paginate(8),
            'statuses' => Order::STATUSES,
            'paymentStatuses' => Order::PAYMENT_STATUSES,
            'sources' => [
                Order::SOURCE_CHECKOUT => 'نرم‌افزار',
                Order::SOURCE_HARDWARE => 'سخت‌افزار',
                Order::SOURCE_CONSULTATION => 'مشاوره',
                Order::SOURCE_QUOTE => 'پیش‌فاکتور',
                Order::SOURCE_MANUAL => 'دستی',
            ],
        ]);
    }
}

<?php

namespace App\Livewire\Admin\Components;

use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use Packages\Catalog\Models\Product;
use Packages\Sales\Models\Quote;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * جستجوی سراسری هدر پنل — نتایج تابع مجوزهای واقعی کاربر
 */
class GlobalSearch extends Component
{
    public string $query = '';

    public bool $open = false;

    public function updatedQuery(): void
    {
        $this->open = mb_strlen(trim($this->query)) >= 2;
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function openOnFocus(): void
    {
        $this->open = mb_strlen(trim($this->query)) >= 2;
    }

    /**
     * @return array<string, array{label: string, icon: string, items: array<int, array{title: string, sub: string, url: string, meta: string}>}>
     */
    #[Computed]
    public function results(): array
    {
        $term = trim($this->query);

        if (mb_strlen($term) < 2) {
            return [];
        }

        $user = auth()->user();
        $results = [];

        // سفارش‌ها
        if ($user->canAccessAdminPath('admin/crm/orders')) {
            $orders = Order::query()
                ->with('customer:id,full_name,company_name,mobile')
                ->where(fn ($q) => $q
                    ->where('order_number', 'like', "%{$term}%")
                    ->orWhere('tracking_code', 'like', "%{$term}%"))
                ->latest()
                ->limit(4)
                ->get()
                ->filter(fn ($order) => $user->canAccessAdminPath('admin/crm/orders/'.$order->id));

            $results['orders'] = [
                'label' => 'سفارش‌ها',
                'icon' => 'fas fa-shopping-cart',
                'url' => route('admin.crm.orders'),
                'items' => $orders->map(fn (Order $order) => [
                    'title' => $order->order_number,
                    'sub' => $order->customer?->full_name ?? 'بدون مشتری',
                    'url' => route('admin.crm.orders.show', $order),
                    'meta' => Order::PAYMENT_STATUSES[$order->payment_status] ?? '—',
                ])->values()->all(),
            ];
        }

        // مشتریان
        if ($user->canAccessAdminPath('admin/crm/customers')) {
            $customers = Customer::query()
                ->where(fn ($q) => $q
                    ->where('full_name', 'like', "%{$term}%")
                    ->orWhere('company_name', 'like', "%{$term}%")
                    ->orWhere('mobile', 'like', "%{$term}%"))
                ->latest()
                ->limit(4)
                ->get()
                ->filter(fn ($customer) => $user->canAccessAdminPath('admin/crm/customers/'.$customer->id));

            $results['customers'] = [
                'label' => 'مشتریان',
                'icon' => 'fas fa-users',
                'url' => route('admin.crm.customers'),
                'items' => $customers->map(fn (Customer $customer) => [
                    'title' => $customer->full_name,
                    'sub' => $customer->company_name ?: ($customer->mobile ?? '—'),
                    'url' => route('admin.crm.customers.show', $customer),
                    'meta' => Customer::STATUSES[$customer->status] ?? '',
                ])->values()->all(),
            ];
        }

        // پیش‌فاکتورها
        if ($user->canAccessAdminPath('admin/crm/quotes')) {
            $quotes = Quote::query()
                ->where('quote_number', 'like', "%{$term}%")
                ->latest()
                ->limit(3)
                ->get()
                ->filter(fn ($quote) => $user->canAccessAdminPath('admin/crm/quotes/'.$quote->id));

            $results['quotes'] = [
                'label' => 'پیش‌فاکتورها',
                'icon' => 'fas fa-file-invoice-dollar',
                'url' => route('admin.crm.quotes'),
                'items' => $quotes->map(fn (Quote $quote) => [
                    'title' => $quote->quote_number,
                    'sub' => $quote->customer_name ?? '',
                    'url' => route('admin.crm.quotes.show', $quote),
                    'meta' => Quote::STATUSES[$quote->status] ?? '',
                ])->values()->all(),
            ];
        }

        // محصولات
        if ($user->canAccessAdminPath('admin/catalog/products')) {
            $products = Product::query()
                ->where('name', 'like', "%{$term}%")
                ->latest()
                ->limit(3)
                ->get();

            $results['products'] = [
                'label' => 'محصولات',
                'icon' => 'fas fa-box-open',
                'url' => route('catalog.products'),
                'items' => $products->map(fn (Product $product) => [
                    'title' => $product->name,
                    'sub' => $product->sku ?: '',
                    'url' => route('catalog.products'),
                    'meta' => $product->is_active ? 'فعال' : 'غیرفعال',
                ])->values()->all(),
            ];
        }

        return collect($results)->filter(fn ($group) => ! empty($group['items']))->all();
    }

    public function render()
    {
        return view('livewire.admin.components.global-search');
    }
}

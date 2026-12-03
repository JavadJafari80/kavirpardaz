<?php

namespace Packages\Sales\Http\Livewire\Admin;

use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Quote;
use App\Services\ActivityLogger;
use Packages\Pricing\Services\PricingService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Validate;
use Livewire\Component;

class QuoteList extends Component
{
    public $quotes = [];

    public $lastPage = 1;

    public $search = '';

    public $statusFilter = '';

    public $customerFilter = '';

    public $customers = [];

    public $statuses = [];

    public array $filters = [
        'search' => '',
        'status' => '',
        'customer' => '',
    ];

    public bool $showForm = false;

    public bool $showItems = false;

    public ?int $editingId = null;

    #[Validate('nullable|exists:customers,id')]
    public $customer_id = null;

    #[Validate('required|string|max:200')]
    public $customer_name = '';

    #[Validate('nullable|string|max:200')]
    public $customer_phone = '';

    #[Validate('nullable|email|max:200')]
    public $customer_email = '';

    #[Validate('required|in:draft,pending_approval,sent,accepted,rejected,expired')]
    public $status = Quote::STATUS_DRAFT;

    #[Validate('nullable|date|after_or_equal:today')]
    public $valid_until = '';

    #[Validate('nullable|string')]
    public $terms = '';

    #[Validate('required|array|min:1')]
    public array $items = [];

    public string $newItemProductId = '';

    public int $newItemQuantity = 1;

    public string $discountCode = '';

    public ?int $taxRateId = null;

    public function mount(): void
    {
        $this->customers = Customer::orderBy('full_name')->get();
        $this->statuses = Quote::STATUSES;
        $this->filters = [
            'search' => $this->search,
            'status' => $this->statusFilter,
            'customer' => $this->customerFilter,
        ];
        $this->loadQuotes();
    }

    public function loadQuotes(): void
    {
        $this->filters = [
            'search' => $this->search,
            'status' => $this->statusFilter,
            'customer' => $this->customerFilter,
        ];

        $query = Quote::with(['customer', 'items.product', 'creator'])
            ->when($this->search, fn ($q) => $q->where(function ($query) {
                $query->where('quote_number', 'like', "%{$this->search}%")
                    ->orWhere('customer_name', 'like', "%{$this->search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('full_name', 'like', "%{$this->search}%"));
            }))
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->customerFilter, fn ($q) => $q->where('customer_id', $this->customerFilter))
            ->orderByDesc('created_at');

        $perPage = 15;
        $page = request()->get('page', 1);
        $results = $query->paginate($perPage, ['*'], 'page', $page);

        $this->quotes = $results->items();
        $this->lastPage = $results->lastPage();
    }

    public function updatedSearch(): void
    {
        $this->filters['search'] = $this->search;
        $this->loadQuotes();
    }

    public function updatedStatusFilter(): void
    {
        $this->filters['status'] = $this->statusFilter;
        $this->loadQuotes();
    }

    public function updatedCustomerFilter(): void
    {
        $this->filters['customer'] = $this->customerFilter;
        $this->loadQuotes();
    }

    public function openForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->customer_id = null;
        $this->customer_name = '';
        $this->customer_phone = '';
        $this->customer_email = '';
        $this->status = Quote::STATUS_DRAFT;
        $this->valid_until = '';
        $this->terms = '';
        $this->items = [];
        $this->newItemProductId = '';
        $this->newItemQuantity = 1;
        $this->discountCode = '';
        $this->taxRateId = null;
        $this->showForm = true;
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->resetValidation();
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function addItem(): void
    {
        $this->validateOnly(['newItemProductId' => 'required|exists:products,id', 'newItemQuantity' => 'required|integer|min:1']);

        $productId = (int) $this->newItemProductId;
        $quantity = (int) $this->newItemQuantity;

        if (isset($this->items[$productId])) {
            $this->items[$productId]['quantity'] += $quantity;
        } else {
            $product = \Packages\Catalog\Models\Product::find($productId);
            $this->items[$productId] = [
                'product_id' => $productId,
                'product_name' => $product?->name ?? '',
                'quantity' => $quantity,
            ];
        }

        $this->newItemProductId = '';
        $this->newItemQuantity = 1;
    }

    public function removeItem(string $productId): void
    {
        unset($this->items[$productId]);
    }

    public function updateItemQuantity(string $key, int $quantity): void
    {
        if ($quantity < 1) {
            return;
        }
        $this->items[$key]['quantity'] = $quantity;
    }

    public function save(PricingService $pricing): void
    {
        $this->validate();

        $itemsInput = array_values($this->items);
        $calcItems = [];
        foreach ($itemsInput as $item) {
            $calcItems[] = [
                'product_id' => (int) $item['product_id'],
                'quantity' => (int) $item['quantity'],
            ];
        }

        $customer = null;
        if ($this->customer_id) {
            $customer = Customer::find($this->customer_id);
        }

        try {
            DB::transaction(function () use ($pricing, $customer, $calcItems) {
                $quote = $pricing->createQuote([
                    'customer_name' => $customer?->full_name ?? $this->customer_name,
                    'customer_phone' => $customer?->mobile ?? $this->customer_phone,
                    'customer_email' => $customer?->email ?? $this->customer_email,
                    'status' => $this->status,
                    'valid_until' => $this->valid_until ?: null,
                    'items' => $calcItems,
                    'discount_code' => $this->discountCode ?: null,
                    'tax_rate_id' => $this->taxRateId,
                    'authorized_by' => $this->requiresAuthorization() ? auth()->id() : null,
                ], auth()->user());

                if ($customer) {
                    $quote->update([
                        'customer_id' => $customer->id,
                        'customer_company' => $customer->company_name,
                        'customer_address' => $customer->address,
                    ]);
                }

                ActivityLogger::log('create', 'ایجاد پیشنهاد قیمت '.$quote->quote_number.' — مبلغ '.$quote->total_amount, 'crm', $quote);
            });

            session()->flash('success', 'پیشنهاد قیمت با موفقیت ایجاد شد.');
            $this->closeForm();
            $this->loadQuotes();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ایجاد پیشنهاد قیمت: '.$e->getMessage());
        }
    }

    private function requiresAuthorization(): bool
    {
        return ! empty($this->discountCode);
    }

    public function deleteQuote(int $quoteId): void
    {
        $quote = Quote::findOrFail($quoteId);
        $number = $quote->quote_number;
        $quote->delete();
        ActivityLogger::log('delete', 'حذف پیشنهاد قیمت '.$number, 'crm');
        session()->flash('success', 'پیشنهاد قیمت حذف شد.');
        $this->loadQuotes();
    }

    public function render()
    {
        return view('livewire.admin.crm.quote-list', [
            'customers' => $this->customers,
            'statuses' => $this->statuses,
        ])->layout('admin.layouts.master');
    }
}

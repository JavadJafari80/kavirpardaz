<?php

namespace Packages\Pricing\Http\Livewire\Public;

use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductPackage;
use Packages\Catalog\Models\TaxRate;
use Packages\Pricing\Services\PricingService;
use Packages\Catalog\Services\ProductDependencyService;
use Livewire\Component;
use Livewire\WithPagination;

class PricingConfigurator extends Component
{
    use WithPagination;

    public int $step = 1;

    public const TOTAL_STEPS = 6;

    // Step 1: Purchase type
    public ?string $purchaseType = null; // 'new', 'existing'

    // Step 2: Product selection
    public array $selectedProducts = []; // product_id => quantity

    public array $productQuantities = [];

    // Step 3: Package selection
    public array $selectedPackages = []; // package_id => true

    // Step 4: Systems & subsystems (already covered by product selection)
    // Additional dependencies are resolved automatically

    // Step 5: Optional features
    public array $selectedOptionalFeatures = []; // product_id => quantity

    // Step 6: Review
    public ?string $customerName = null;

    public ?string $customerPhone = null;

    public ?string $customerEmail = null;

    public ?string $discountCode = null;

    public ?int $taxRateId = null;

    // Calculated pricing
    public array $calculation = [];

    public array $validationErrors = [];

    public bool $isCalculating = false;

    public bool $showSummary = false;

    public function mount()
    {
        $this->resetSelections();
    }

    public function resetSelections()
    {
        $this->selectedProducts = [];
        $this->selectedPackages = [];
        $this->selectedOptionalFeatures = [];
        $this->productQuantities = [];
        $this->calculation = [];
        $this->validationErrors = [];
        $this->step = 1;
    }

    public function updatedPurchaseType()
    {
        $this->step = 2;
    }

    public function selectPurchaseType(string $type): void
    {
        if (! in_array($type, ['new', 'existing'], true)) {
            return;
        }

        $this->purchaseType = $type;
        $this->validationErrors = [];

        if ($this->step === 1) {
            $this->step = 2;
        }
    }

    public function toggleProduct(int $productId)
    {
        if (isset($this->selectedProducts[$productId])) {
            unset($this->selectedProducts[$productId]);
            unset($this->productQuantities[$productId]);
        } else {
            $this->selectedProducts[$productId] = true;
            $this->productQuantities[$productId] = 1;
        }

        $this->recalculate();
    }

    public function updateQuantity(int $productId, int $quantity)
    {
        if ($quantity < 1) {
            $quantity = 1;
        }

        $this->productQuantities[$productId] = $quantity;
        $this->selectedProducts[$productId] = true;

        $this->recalculate();
    }

    public function togglePackage(int $packageId)
    {
        if (isset($this->selectedPackages[$packageId])) {
            unset($this->selectedPackages[$packageId]);
        } else {
            $this->selectedPackages[$packageId] = true;
        }

        $this->recalculate();
    }

    public function toggleOptionalFeature(int $productId)
    {
        if (isset($this->selectedOptionalFeatures[$productId])) {
            unset($this->selectedOptionalFeatures[$productId]);
        } else {
            $this->selectedOptionalFeatures[$productId] = 1;
        }

        $this->recalculate();
    }

    public function updateOptionalQuantity(int $productId, int $quantity)
    {
        if ($quantity < 1) {
            $quantity = 1;
        }

        $this->selectedOptionalFeatures[$productId] = $quantity;
        $this->recalculate();
    }

    public function nextStep()
    {
        $this->validationErrors = [];

        if ($this->step === 1 && ! $this->purchaseType) {
            $this->validationErrors['purchaseType'] = 'نوع خرید را انتخاب کنید.';

            return;
        }

        if ($this->step === 2 && count($this->selectedProducts) === 0) {
            $this->validationErrors['products'] = 'حداقل یک محصول انتخاب شود.';

            return;
        }

        if ($this->step < self::TOTAL_STEPS) {
            $this->step++;
        }
    }

    public function prevStep()
    {
        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function goToStep(int $step)
    {
        if ($step >= 1 && $step <= self::TOTAL_STEPS) {
            $this->step = $step;
        }
    }

    public function recalculate()
    {
        $this->isCalculating = true;

        try {
            $allSelections = $this->selectedProducts + $this->selectedOptionalFeatures;

            // Convert to product_id => quantity format
            $items = [];
            foreach ($allSelections as $productId => $selected) {
                if ($selected === true) {
                    $items[] = [
                        'product_id' => $productId,
                        'quantity' => $this->productQuantities[$productId] ?? 1,
                    ];
                } elseif (is_int($selected) && $selected > 0) {
                    $items[] = [
                        'product_id' => $productId,
                        'quantity' => $selected,
                    ];
                }
            }

            if (count($items) === 0) {
                $this->calculation = [];
                $this->isCalculating = false;

                return;
            }

            $packageIds = array_keys($this->selectedPackages);

            $pricingService = app(PricingService::class);
            $this->calculation = $pricingService->calculate([
                'items' => $items,
                'package_ids' => $packageIds,
                'discount_code' => $this->discountCode,
                'tax_rate_id' => $this->taxRateId,
            ]);

            // Validate dependencies
            $selectionsMap = [];
            foreach ($items as $item) {
                $selectionsMap[$item['product_id']] = $item['quantity'];
            }

            app(ProductDependencyService::class)->validateSelection($selectionsMap);

            $this->validationErrors = [];
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->validationErrors = $e->errors();
            $this->calculation = [];
        } catch (\Throwable $e) {
            $this->validationErrors['general'] = 'خطا در محاسبه قیمت: '.$e->getMessage();
            $this->calculation = [];
        }

        $this->isCalculating = false;
    }

    public function updatedTaxRateId()
    {
        $this->recalculate();
    }

    public function updatedDiscountCode()
    {
        $this->recalculate();
    }

    public function submitQuoteRequest()
    {
        $this->validate([
            'customerName' => 'required|string|max:100',
            'customerPhone' => 'required|string|max:30',
            'customerEmail' => 'required|email|max:255',
        ]);

        if (count($this->selectedProducts) === 0 && count($this->selectedOptionalFeatures) === 0) {
            session()->flash('error', 'حداقل یک محصول انتخاب شود.');

            return;
        }

        if (empty($this->calculation)) {
            session()->flash('error', 'قیمت محاسبه نشده است. لطفاً ابتدا پیکربندی را بررسی کنید.');

            return;
        }

        try {
            $creator = auth()->user();
            if (! $creator) {
                // Create a guest user or use system user
                $creator = \App\Models\User::first();
            }

            if (! $creator) {
                session()->flash('error', 'در حال حاضر امکان ثبت درخواست وجود ندارد. لطفاً با ما تماس بگیرید.');

                return;
            }

            $items = [];

            foreach ($this->selectedProducts as $productId => $selected) {
                if ($selected) {
                    $items[] = [
                        'product_id' => (int) $productId,
                        'quantity' => (int) ($this->productQuantities[$productId] ?? 1),
                    ];
                }
            }

            foreach ($this->selectedOptionalFeatures as $productId => $quantity) {
                $items[] = [
                    'product_id' => (int) $productId,
                    'quantity' => (int) $quantity,
                ];
            }

            $quoteData = [
                'customer_name' => $this->customerName,
                'customer_phone' => $this->customerPhone,
                'customer_email' => $this->customerEmail,
                'status' => 'draft',
                'items' => $items,
                'discount_code' => $this->discountCode,
                'tax_rate_id' => $this->taxRateId,
                'package_ids' => array_keys($this->selectedPackages),
            ];

            app(PricingService::class)->createQuote($quoteData, $creator);

            session()->flash('success', 'درخواست قیمت‌گذاری با موفقیت ثبت شد. در کوتاه‌ترین زمان با شما تماس خواهیم گرفت.');
            $this->resetSelections();
            $this->step = 1;
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ثبت درخواست: '.$e->getMessage());
        }
    }

    public function getSelectedProductsCollectionProperty()
    {
        if (count($this->selectedProducts) === 0) {
            return collect();
        }

        return Product::whereIn('id', array_keys($this->selectedProducts))
            ->where('is_active', true)
            ->with(['images', 'category'])
            ->get()
            ->map(function ($product) {
                return [
                    'product' => $product,
                    'quantity' => $this->productQuantities[$product->id] ?? 1,
                ];
            });
    }

    public function getAvailableProductsProperty()
    {
        return Product::active()
            ->whereIn('type', [Product::TYPE_MAIN, Product::TYPE_SOFTWARE, Product::TYPE_SYSTEM, Product::TYPE_SUBSYSTEM])
            ->with(['images', 'category'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function getAvailablePackagesProperty()
    {
        return ProductPackage::active()->with('products')->get();
    }

    public function getAvailableOptionalFeaturesProperty()
    {
        return Product::active()
            ->where('type', Product::TYPE_OPTIONAL_FEATURE)
            ->with(['images'])
            ->get();
    }

    public function getAvailableTaxRatesProperty()
    {
        return TaxRate::active()->get();
    }

    public function getStepPercentProperty()
    {
        return (($this->step - 1) / (self::TOTAL_STEPS - 1)) * 100;
    }

    public function render()
    {
        return view('livewire.public.pricing-configurator', [
            'availableProducts' => $this->availableProducts,
            'availablePackages' => $this->availablePackages,
            'availableOptionalFeatures' => $this->availableOptionalFeatures,
            'availableTaxRates' => $this->availableTaxRates,
            'selectedProductsCollection' => $this->selectedProductsCollection,
            'stepPercent' => $this->stepPercent,
        ]);
    }
}

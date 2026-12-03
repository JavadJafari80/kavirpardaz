<?php

namespace Packages\Catalog\Http\Livewire;

use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductDependencyRule;
use Packages\Catalog\Models\ProductPackage;
use App\Services\ActivityLogger;
use Packages\Catalog\Services\ProductDependencyService;
use Livewire\Component;

class DependencyRuleList extends Component
{
    public $rules = [];

    public bool $showForm = false;

    public ?int $editingId = null;

    public int $sourceProductId = 0;

    public string $relationType = ProductDependencyRule::REL_REQUIRES;

    public ?int $targetProductId = null;

    public ?int $targetPackageId = null;

    public ?int $minQuantity = null;

    public ?int $maxQuantity = null;

    public string $description = '';

    public $products = [];

    public $packages = [];

    public const RELATION_LABELS = [
        ProductDependencyRule::REL_REQUIRES => 'نیاز دارد به (الزامی)',
        ProductDependencyRule::REL_EXCLUDES => 'ناهماهنگ است با (مונע)',
        ProductDependencyRule::REL_REQUIRES_PACKAGE => 'نیاز دارد به بسته',
        ProductDependencyRule::REL_MIN_QUANTITY => 'حداقل تعداد برای خود محصول',
        ProductDependencyRule::REL_MAX_QUANTITY => 'حداکثر تعداد برای خود محصول',
        ProductDependencyRule::REL_MUTUALLY_EXCLUSIVE => 'هم‌زمان با انتخاب نیست',
    ];

    public function mount(): void
    {
        $this->load();
    }

    public function load(): void
    {
        $this->rules = ProductDependencyRule::with(['sourceProduct', 'targetProduct', 'targetPackage'])
            ->orderBy('id', 'desc')
            ->get();

        $this->products = Product::active()->orderBy('name')->get();
        $this->packages = ProductPackage::active()->orderBy('name')->get();
    }

    public function openForm(?int $ruleId = null): void
    {
        $this->resetValidation();
        $this->editingId = $ruleId;
        $this->sourceProductId = 0;
        $this->relationType = ProductDependencyRule::REL_REQUIRES;
        $this->targetProductId = null;
        $this->targetPackageId = null;
        $this->minQuantity = null;
        $this->maxQuantity = null;
        $this->description = '';

        if ($ruleId) {
            $rule = ProductDependencyRule::findOrFail($ruleId);
            $this->sourceProductId = (int) $rule->source_product_id;
            $this->relationType = $rule->relation_type;
            $this->targetProductId = (int) $rule->target_product_id;
            $this->targetPackageId = (int) $rule->target_package_id;
            $this->minQuantity = (int) $rule->min_quantity;
            $this->maxQuantity = (int) $rule->max_quantity;
            $this->description = $rule->description ?? '';
        }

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

    public function updatedRelationType(): void
    {
        $this->targetProductId = null;
        $this->targetPackageId = null;
        $this->minQuantity = null;
        $this->maxQuantity = null;
    }

    public function rules(): array
    {
        $rules = [
            'sourceProductId' => 'required|integer|exists:products,id',
            'relationType' => 'required|in:'.implode(',', array_keys(self::RELATION_LABELS)),
            'description' => 'nullable|string|max:500',
        ];

        if (in_array($this->relationType, [ProductDependencyRule::REL_REQUIRES, ProductDependencyRule::REL_EXCLUDES, ProductDependencyRule::REL_MUTUALLY_EXCLUSIVE])) {
            $rules['targetProductId'] = 'required|integer|exists:products,id';
        }

        if ($this->relationType === ProductDependencyRule::REL_REQUIRES_PACKAGE) {
            $rules['targetPackageId'] = 'required|integer|exists:product_packages,id';
        }

        if ($this->relationType === ProductDependencyRule::REL_MIN_QUANTITY) {
            $rules['minQuantity'] = 'required|integer|min:1';
        }

        if ($this->relationType === ProductDependencyRule::REL_MAX_QUANTITY) {
            $rules['maxQuantity'] = 'required|integer|min:1';
        }

        return $rules;
    }

    protected $messages = [
        'sourceProductId.required' => 'محصول مبدا الزامی است.',
        'targetProductId.required' => 'محصول مقصد الزامی است.',
        'targetPackageId.required' => 'بسته مقصد الزامی است.',
        'minQuantity.required' => 'حداقل تعداد الزامی است.',
        'maxQuantity.required' => 'حداکثر تعداد الزامی است.',
    ];

    public function saveRule(ProductDependencyService $dependency): void
    {
        $this->validate();

        if ($this->sourceProductId > 0 && in_array($this->relationType, [ProductDependencyRule::REL_REQUIRES, ProductDependencyRule::REL_EXCLUDES, ProductDependencyRule::REL_MUTUALLY_EXCLUSIVE])) {
            if ((int) $this->targetProductId === $this->sourceProductId) {
                $this->addError('targetProductId', 'محصول مبدا و مقصد نمی‌توانند یکی باشند.');

                return;
            }

            if ($this->relationType === ProductDependencyRule::REL_REQUIRES && $dependency->wouldCreateCycle($this->sourceProductId, (int) $this->targetProductId)) {
                $this->addError('targetProductId', 'این وابستگی باعث ایجاد چکره در وابستگی‌ها می‌شود و مجاز نیست.');

                return;
            }
        }

        try {
            if ($this->editingId) {
                $rule = ProductDependencyRule::findOrFail($this->editingId);
                $rule->update([
                    'source_product_id' => $this->sourceProductId,
                    'relation_type' => $this->relationType,
                    'target_product_id' => $this->targetProductId,
                    'target_package_id' => $this->targetPackageId,
                    'min_quantity' => $this->minQuantity,
                    'max_quantity' => $this->maxQuantity,
                    'description' => $this->description,
                    'is_active' => true,
                ]);
                ActivityLogger::log('update', 'ویرایش وابستگی محصول: '.$rule->sourceProduct->name.' -> '.$rule->getRelationLabel(), 'catalog', $rule);
                session()->flash('success', 'قوانین وابستگی بروزرسانی شد.');
            } else {
                $rule = ProductDependencyRule::create([
                    'source_product_id' => $this->sourceProductId,
                    'relation_type' => $this->relationType,
                    'target_product_id' => $this->targetProductId,
                    'target_package_id' => $this->targetPackageId,
                    'min_quantity' => $this->minQuantity,
                    'max_quantity' => $this->maxQuantity,
                    'description' => $this->description,
                    'is_active' => true,
                ]);
                ActivityLogger::log('create', 'ایجاد وابستگی محصول: '.$rule->sourceProduct->name.' -> '.$rule->getRelationLabel(), 'catalog', $rule);
                session()->flash('success', 'قوانین وابستگی ایجاد شد.');
            }

            $this->closeForm();
            $this->load();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره وابستگی.');
        }
    }

    public function toggleRule(int $ruleId): void
    {
        $rule = ProductDependencyRule::findOrFail($ruleId);
        $rule->update(['is_active' => ! $rule->is_active]);
        ActivityLogger::log('update', 'تغییر وضعیت وابستگی: '.$rule->sourceProduct->name, 'catalog', $rule);
        session()->flash('success', 'وضعیت وابستگی تغییر کرد.');
        $this->load();
    }

    public function deleteRule(int $ruleId): void
    {
        $rule = ProductDependencyRule::findOrFail($ruleId);
        $name = $rule->sourceProduct->name;
        $rule->delete();
        ActivityLogger::log('delete', 'حذف وابستگی محصول: '.$name, 'catalog');
        session()->flash('success', 'وابستگی حذف شد.');
        $this->load();
    }

    public function render()
    {
        return view('livewire.admin.catalog.dependency-list')
            ->layout('admin.layouts.master');
    }
}

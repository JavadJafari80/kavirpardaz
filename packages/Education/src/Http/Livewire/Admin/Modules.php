<?php

namespace Packages\Education\Http\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use Packages\Catalog\Models\Product;
use Packages\Education\Http\Livewire\Concerns\GuardsEducationAdmin;
use Packages\Education\Models\Course;
use Packages\Education\Models\Module;
use Packages\Education\Models\SoftwareMapping;
use Packages\Education\Services\EducationContentService;
use Packages\Pricing\Models\PricingModule;

class Modules extends Component
{
    use GuardsEducationAdmin;
    use WithFileUploads;

    public $courseId = '';

    public $pricingModuleId = '';

    public $catalogProductId = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $description = '';

    public $price = 0;

    public $sale_price = '';

    public $sale_starts_at = '';

    public $sale_ends_at = '';

    public bool $is_free = false;

    public bool $sale_enabled = true;

    public bool $price_on_request = false;

    public bool $is_published = false;

    public int $sort_order = 0;

    public $image;

    public function updatedCourseId(): void
    {
        $this->cancel();
        $this->pricingModuleId = '';
        $this->catalogProductId = '';
    }

    public function openCreate(): void
    {
        $this->cancel();
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->reset(['editingId', 'title', 'description', 'image', 'sale_starts_at', 'sale_ends_at']);
        $this->price = 0;
        $this->sale_price = '';
        $this->is_free = false;
        $this->sale_enabled = true;
        $this->price_on_request = false;
        $this->is_published = false;
        $this->sort_order = 0;
        $this->showForm = false;
    }

    public function edit(int $id): void
    {
        $module = $this->selectedCourseModule($id);
        $this->showForm = true;
        $this->editingId = $module->id;
        $this->title = $module->title;
        $this->description = (string) $module->description;
        $this->price = $module->price;
        $this->sale_price = $module->sale_price ?? '';
        $this->sale_starts_at = optional($module->sale_starts_at)->format('Y-m-d\TH:i');
        $this->sale_ends_at = optional($module->sale_ends_at)->format('Y-m-d\TH:i');
        $this->is_free = (bool) $module->is_free;
        $this->sale_enabled = (bool) $module->sale_enabled;
        $this->price_on_request = (bool) $module->price_on_request;
        $this->is_published = (bool) $module->is_published;
        $this->sort_order = (int) $module->sort_order;
    }

    public function adoptPricing(EducationContentService $content): void
    {
        $data = $this->validate([
            'courseId' => 'required|integer|exists:edu_courses,id',
            'pricingModuleId' => 'required|integer|exists:pricing_modules,id',
        ]);
        $content->adoptPricingModule(Course::query()->findOrFail($data['courseId']), (int) $data['pricingModuleId']);
        $this->pricingModuleId = '';
        session()->flash('education_notice', 'ماژول سپیدار به این دوره وصل شد. قیمت را جداگانه تنظیم کنید.');
    }

    public function adoptDasht(EducationContentService $content): void
    {
        $data = $this->validate([
            'courseId' => 'required|integer|exists:edu_courses,id',
            'catalogProductId' => 'required|integer|exists:products,id',
        ]);
        $content->adoptDashtProduct(Course::query()->findOrFail($data['courseId']), (int) $data['catalogProductId']);
        $this->catalogProductId = '';
        session()->flash('education_notice', 'نسخه دشت به این دوره اضافه شد.');
    }

    public function save(EducationContentService $content): void
    {
        $course = Course::query()->findOrFail($this->courseId);
        $module = $this->editingId ? $this->selectedCourseModule($this->editingId) : null;
        if (! $module && $course->module_source === Course::SOURCE_SEPIDAR) {
            $this->addError('title', 'برای سپیدار ماژول را از فهرست نرم‌افزار انتخاب کنید.');

            return;
        }
        $data = $this->validate(array_merge($this->saleRules(), [
            'courseId' => 'required|integer|exists:edu_courses,id',
            'title' => 'required|string|max:180',
            'description' => 'nullable|string|max:20000',
            'is_published' => 'boolean',
            'sort_order' => 'integer|min:0|max:9999',
            'image' => 'nullable|image|max:4096',
        ]));
        $content->saveModule([
            'course_id' => $course->id,
            'catalog_product_id' => $module?->catalog_product_id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'] ?? 0,
            'sale_price' => $data['sale_price'] ?? null,
            'sale_starts_at' => $data['sale_starts_at'] ?? null,
            'sale_ends_at' => $data['sale_ends_at'] ?? null,
            'is_free' => $data['is_free'] ?? false,
            'sale_enabled' => $data['sale_enabled'] ?? true,
            'price_on_request' => $data['price_on_request'] ?? false,
            'is_published' => $data['is_published'] ?? false,
            'sort_order' => $data['sort_order'] ?? 0,
            'image' => $this->image,
        ], $module);
        $this->cancel();
        session()->flash('education_notice', 'ماژول ذخیره شد.');
    }

    public function delete(int $id, EducationContentService $content): void
    {
        $content->deleteModule($this->selectedCourseModule($id));
        session()->flash('education_notice', 'ماژول حذف شد. مجوزهای قبلی باقی ماندند.');
    }

    public function render()
    {
        $course = $this->courseId ? Course::query()->find($this->courseId) : null;
        $modules = $course
            ? $course->modules()->with(['softwareMappings', 'catalogProduct:id,name'])->get()
            : collect();
        $mappedIds = SoftwareMapping::query()->pluck('pricing_module_id');
        $pricingModules = $course && $course->module_source === Course::SOURCE_SEPIDAR
            ? PricingModule::query()
                ->active()
                ->whereHas('plan.product', fn ($query) => $query
                    ->where('calculator_type', Product::CALCULATOR_MODULE)
                    ->where('is_active', true))
                ->whereNotIn('id', $mappedIds)
                ->orderBy('name')
                ->get(['id', 'name', 'code'])
            : collect();
        $linkedProducts = $modules->pluck('catalog_product_id')->filter();
        $dashtProducts = $course && $course->module_source === Course::SOURCE_DASHT
            ? Product::query()
                ->where('calculator_type', Product::CALCULATOR_DASHT)
                ->where('is_active', true)
                ->whereNotIn('id', $linkedProducts)
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        return view('education::admin.modules', [
            'courses' => Course::query()->orderBy('sort_order')->orderBy('title')->get(),
            'course' => $course,
            'modules' => $modules,
            'pricingModules' => $pricingModules,
            'dashtProducts' => $dashtProducts,
        ])->layout('admin.layouts.master');
    }

    private function selectedCourseModule(int $id): Module
    {
        return Module::query()
            ->where('course_id', $this->courseId)
            ->findOrFail($id);
    }
}

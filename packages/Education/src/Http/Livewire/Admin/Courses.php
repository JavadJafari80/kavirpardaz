<?php

namespace Packages\Education\Http\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use Packages\Education\Http\Livewire\Concerns\GuardsEducationAdmin;
use Packages\Education\Models\Bundle;
use Packages\Education\Models\Category;
use Packages\Education\Models\Course;
use Packages\Education\Models\Module;
use Packages\Education\Models\Video;
use Packages\Education\Services\EducationContentService;

class Courses extends Component
{
    use GuardsEducationAdmin;
    use WithFileUploads;

    public bool $showForm = false;

    public bool $showBundleForm = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $slug = '';

    public string $module_source = Course::SOURCE_MANUAL;

    public string $excerpt = '';

    public string $description = '';

    public $category_id = '';

    public string $instructor_name = '';

    public string $level = 'all';

    public $discount_percent = '';

    public $sale_starts_at = '';

    public $sale_ends_at = '';

    public bool $is_free = false;

    public bool $sale_enabled = true;

    public bool $price_on_request = false;

    public bool $is_published = false;

    public bool $is_featured = false;

    public int $sort_order = 0;

    public string $seo_title = '';

    public string $seo_description = '';

    public $intro_video_id = '';

    public $cover;

    public $banner;

    public string $bundleTitle = '';

    public $bundlePrice = 0;

    public array $bundleModuleIds = [];

    public bool $bundlePublished = false;

    public function openCreate(): void
    {
        $this->cancel();
        $this->showForm = true;
    }

    public function openBundle(): void
    {
        $this->reset(['bundleTitle', 'bundleModuleIds']);
        $this->bundlePrice = 0;
        $this->bundlePublished = false;
        $this->showBundleForm = true;
    }

    public function cancel(): void
    {
        $this->reset(['editingId', 'title', 'slug', 'excerpt', 'description', 'cover', 'banner', 'seo_title', 'seo_description', 'instructor_name', 'intro_video_id', 'sale_starts_at', 'sale_ends_at', 'discount_percent']);
        $this->module_source = Course::SOURCE_MANUAL;
        $this->category_id = '';
        $this->level = 'all';
        $this->is_free = false;
        $this->sale_enabled = true;
        $this->price_on_request = false;
        $this->is_published = false;
        $this->is_featured = false;
        $this->sort_order = 0;
        $this->showForm = false;
    }

    public function edit(int $id): void
    {
        $course = Course::query()->findOrFail($id);
        $this->showForm = true;
        $this->editingId = $course->id;
        $this->title = $course->title;
        $this->slug = $course->slug;
        $this->module_source = $course->module_source ?: Course::SOURCE_MANUAL;
        $this->excerpt = (string) $course->excerpt;
        $this->description = (string) $course->description;
        $this->category_id = $course->category_id ?: '';
        $this->instructor_name = (string) $course->instructor_name;
        $this->level = $course->level;
        $this->discount_percent = $course->discount_percent === null ? '' : rtrim(rtrim((string) $course->discount_percent, '0'), '.');
        $this->sale_starts_at = optional($course->sale_starts_at)->format('Y-m-d\TH:i');
        $this->sale_ends_at = optional($course->sale_ends_at)->format('Y-m-d\TH:i');
        $this->is_free = (bool) $course->is_free;
        $this->sale_enabled = (bool) $course->sale_enabled;
        $this->price_on_request = (bool) $course->price_on_request;
        $this->is_published = (bool) $course->is_published;
        $this->is_featured = (bool) $course->is_featured;
        $this->sort_order = (int) $course->sort_order;
        $this->seo_title = (string) $course->seo_title;
        $this->seo_description = (string) $course->seo_description;
        $this->intro_video_id = $course->intro_video_id ?: '';
    }

    public function save(EducationContentService $content): void
    {
        if ($this->intro_video_id === '') {
            $this->intro_video_id = null;
        }
        $rules = $this->saleRules();
        unset($rules['price'], $rules['sale_price']);
        $data = $this->validate(array_merge($rules, [
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'title' => 'required|string|max:180',
            'slug' => 'nullable|string|max:180',
            'module_source' => 'required|in:'.implode(',', array_keys(Course::MODULE_SOURCES)),
            'excerpt' => 'nullable|string|max:500',
            'description' => 'nullable|string|max:20000',
            'category_id' => 'nullable|integer|exists:edu_categories,id',
            'instructor_name' => 'nullable|string|max:180',
            'level' => 'required|in:beginner,intermediate,advanced,all',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer|min:0|max:9999',
            'seo_title' => 'nullable|string|max:180',
            'seo_description' => 'nullable|string|max:500',
            'intro_video_id' => 'nullable|integer|exists:edu_videos,id',
            'cover' => 'nullable|image|max:4096',
            'banner' => 'nullable|image|max:4096',
        ]));
        $content->saveCourse($data, $this->editingId ? Course::query()->findOrFail($this->editingId) : null);
        $this->reset(['editingId', 'title', 'slug', 'excerpt', 'description', 'cover', 'banner', 'seo_title', 'seo_description', 'instructor_name', 'intro_video_id']);
        $this->showForm = false;
        session()->flash('education_notice', 'دوره ذخیره شد.');
    }

    public function delete(int $id, EducationContentService $content): void
    {
        $content->deleteCourse(Course::query()->findOrFail($id));
        session()->flash('education_notice', 'دوره حذف شد. سفارش‌ها و مجوزها باقی ماندند.');
    }

    public function saveBundle(EducationContentService $content): void
    {
        $data = $this->validate([
            'bundleTitle' => 'required|string|max:180',
            'bundlePrice' => 'nullable|numeric|min:0',
            'bundleModuleIds' => 'required|array|min:1',
            'bundleModuleIds.*' => 'integer|exists:edu_modules,id',
            'bundlePublished' => 'boolean',
        ]);
        $content->saveBundle([
            'title' => $data['bundleTitle'],
            'price' => $data['bundlePrice'] ?? 0,
            'module_ids' => $data['bundleModuleIds'],
            'is_published' => $data['bundlePublished'] ?? false,
            'sale_enabled' => true,
        ]);
        $this->reset(['bundleTitle', 'bundleModuleIds']);
        $this->bundlePrice = 0;
        $this->showBundleForm = false;
        session()->flash('education_notice', 'مجموعه ذخیره شد.');
    }

    public function render()
    {
        return view('education::admin.courses', [
            'courses' => Course::query()->with(['category', 'modules'])->latest('id')->paginate(20),
            'categories' => Category::query()->orderBy('sort_order')->get(),
            'levels' => config('education.levels', []),
            'modules' => Module::query()->with('course:id,title')->orderBy('title')->get(),
            'bundles' => Bundle::query()->withCount('modules')->latest('id')->limit(20)->get(),
            'introVideos' => $this->editingId
                ? Video::query()
                    ->whereHas('chapter.module', fn ($query) => $query->where('course_id', $this->editingId))
                    ->orderBy('title')
                    ->get(['id', 'title'])
                : collect(),
        ])->layout('admin.layouts.master');
    }
}

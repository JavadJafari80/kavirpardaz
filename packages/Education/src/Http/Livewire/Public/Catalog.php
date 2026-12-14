<?php

namespace Packages\Education\Http\Livewire\Public;

use Livewire\Component;
use Livewire\WithPagination;
use Packages\Education\Models\Bundle;
use Packages\Education\Models\Category;
use Packages\Education\Models\Course;
use Packages\Education\Services\EducationCheckoutService;
use Packages\Education\Services\EducationPriceService;

class Catalog extends Component
{
    use WithPagination;

    public string $q = '';

    public string $category = '';

    public string $level = '';

    public string $price = '';

    public string $sort = 'new';

    protected $queryString = [
        'q' => ['except' => ''],
        'category' => ['except' => ''],
        'level' => ['except' => ''],
        'price' => ['except' => ''],
        'sort' => ['except' => 'new'],
    ];

    public function updatingQ(): void
    {
        $this->resetPage();
    }

    public function buyBundle(int $id, EducationCheckoutService $checkout)
    {
        if (! auth()->check()) {
            return redirect()->guest(route('login'));
        }

        return $checkout->start(auth()->user(), 'bundle', $id);
    }

    public function buyCourse(int $courseId, EducationCheckoutService $checkout)
    {
        $course = Course::query()->where('is_published', true)->find($courseId);
        abort_unless($course, 404);

        if (! auth()->check()) {
            session()->put('url.intended', route('education.courses.show', [
                'course' => $course->slug,
            ]).'?buy_course=1');

            return redirect()->route('login');
        }

        return $checkout->startCourseBundle(auth()->user(), $course);
    }

    public function render()
    {
        $courses = Course::query()
            ->where('is_published', true)
            ->with(['category', 'modules'])
            ->when($this->q !== '', fn ($query) => $query->where('title', 'like', '%'.trim($this->q).'%'))
            ->when($this->category !== '', fn ($query) => $query->where('category_id', (int) $this->category))
            ->when($this->level !== '', fn ($query) => $query->where('level', $this->level))
            ->when($this->price === 'free', fn ($query) => $query->where('is_free', true))
            ->when($this->price === 'paid', fn ($query) => $query->where('is_free', false)->where('price_on_request', false))
            ->when($this->sort === 'price', fn ($query) => $query->orderBy('price'))
            ->when($this->sort === 'featured', fn ($query) => $query->orderByDesc('is_featured'))
            ->when($this->sort !== 'featured' && $this->sort !== 'price', fn ($query) => $query->orderByDesc('is_featured'))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(48);

        $categories = Category::query()->where('is_active', true)->orderBy('sort_order')->get();

        return view('education::public.catalog', [
            'courses' => $courses,
            'categories' => $categories,
            'bundles' => Bundle::query()->where('is_published', true)->withCount('modules')->orderBy('sort_order')->limit(8)->get(),
            'prices' => app(EducationPriceService::class),
            'levels' => config('education.levels', []),
            'showIntro' => $this->q === '' && $this->category === '' && $this->level === '' && $this->price === '',
        ])->layout('layouts.public', [
            'metaTitle' => 'آموزش‌های کویر پرداز ارگ',
            'metaDescription' => 'آموزش نرم‌افزارهای سپیدار، دشت و دوره‌های تخصصی حسابداری در کویر پرداز ارگ.',
            'canonicalUrl' => route('education.index'),
        ]);
    }
}

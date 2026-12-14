<?php

namespace Packages\Education\Http\Livewire\Public;

use Livewire\Component;
use Packages\Education\Models\Course;
use Packages\Education\Models\Module;
use Packages\Education\Services\EducationAccessService;
use Packages\Education\Services\EducationCheckoutService;
use Packages\Education\Services\EducationPriceService;

class ModulePage extends Component
{
    public Course $course;

    public Module $module;

    public function mount(Course $course, string $moduleSlug): void
    {
        $module = Module::query()->where('course_id', $course->id)->where('slug', $moduleSlug)->firstOrFail();
        abort_unless($module->isPubliclyListed(), 404);
        $this->course = $course;
        $this->module = $module;
    }

    public function buy(string $type, int $id, EducationCheckoutService $checkout)
    {
        abort_unless(in_array($type, ['module', 'chapter', 'video'], true), 404);
        if (! auth()->check()) {
            return redirect()->guest(route('login'));
        }

        return $checkout->start(auth()->user(), $type, $id);
    }

    public function render(EducationPriceService $prices, EducationAccessService $access)
    {
        $this->module->load(['chapters.videos', 'course']);
        $user = auth()->user();

        return view('education::public.module', [
            'priceLabel' => $prices->current($this->module),
            'purchasable' => $prices->purchasable($this->module),
            'owned' => $user && $access->canAccessModule($user, $this->module),
            'access' => $access,
            'prices' => $prices,
            'user' => $user,
        ])->layout('layouts.public', [
            'metaTitle' => $this->module->title,
            'metaDescription' => \Illuminate\Support\Str::limit(strip_tags((string) $this->module->description), 160) ?: $this->module->title,
            'canonicalUrl' => route('education.modules.show', ['course' => $this->course->slug, 'moduleSlug' => $this->module->slug]),
            'ogImage' => $this->module->imageUrl(),
        ]);
    }
}

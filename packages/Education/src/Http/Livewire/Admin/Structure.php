<?php

namespace Packages\Education\Http\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use Packages\Education\Http\Livewire\Concerns\GuardsEducationAdmin;
use Packages\Education\Http\Livewire\Concerns\ReportsVideoUploadFailure;
use Packages\Education\Models\Chapter;
use Packages\Education\Models\Course;
use Packages\Education\Models\Module;
use Packages\Education\Models\SoftwareMapping;
use Packages\Education\Models\Video;
use Packages\Education\Services\EducationContentService;
use Packages\Pricing\Models\PricingModule;

class Structure extends Component
{
    use GuardsEducationAdmin;
    use ReportsVideoUploadFailure, WithFileUploads {
        ReportsVideoUploadFailure::_uploadErrored insteadof WithFileUploads;
    }
    public Course $course;

    public bool $showModuleForm = false;

    public bool $showChapterForm = false;

    public bool $showVideoForm = false;

    public bool $showMapForm = false;

    public string $moduleTitle = '';

    public $modulePrice = 0;

    public bool $modulePublished = false;

    public string $chapterTitle = '';

    public $chapterModuleId = '';

    public $chapterPrice = 0;

    public bool $chapterPublished = false;

    public string $videoTitle = '';

    public $videoChapterId = '';

    public $videoPrice = 0;

    public int $videoDuration = 0;

    public string $provider = 'local';

    public string $external_url = '';

    public string $external_provider = '';

    public string $playback_type = 'file';

    public bool $videoFree = false;

    public bool $allowDownload = false;

    public bool $videoPublished = false;

    public $videoFile;

    public $pricingModuleId = '';

    public $mapModuleId = '';

    public function mount(Course $course): void
    {
        $this->course = $course;
    }

    public function openModule(): void
    {
        $this->reset(['moduleTitle']);
        $this->modulePrice = 0;
        $this->modulePublished = false;
        $this->showModuleForm = true;
    }

    public function openChapter(): void
    {
        $this->reset(['chapterTitle', 'chapterModuleId']);
        $this->chapterPrice = 0;
        $this->chapterPublished = false;
        $this->showChapterForm = true;
    }

    public function openVideo(): void
    {
        $this->reset(['videoTitle', 'videoChapterId', 'external_url', 'external_provider', 'videoFile']);
        $this->videoPrice = 0;
        $this->videoDuration = 0;
        $this->provider = 'local';
        $this->playback_type = 'file';
        $this->videoFree = false;
        $this->allowDownload = false;
        $this->videoPublished = false;
        $this->showVideoForm = true;
    }

    public function openMap(): void
    {
        $this->reset(['mapModuleId', 'pricingModuleId']);
        $this->showMapForm = true;
    }

    public function saveModule(EducationContentService $content): void
    {
        $data = $this->validate([
            'moduleTitle' => 'required|string|max:180',
            'modulePrice' => 'nullable|numeric|min:0',
            'modulePublished' => 'boolean',
        ]);
        $content->saveModule([
            'course_id' => $this->course->id,
            'title' => $data['moduleTitle'],
            'price' => $data['modulePrice'] ?? 0,
            'is_published' => $data['modulePublished'] ?? false,
            'sale_enabled' => true,
        ]);
        $this->reset(['moduleTitle']);
        $this->showModuleForm = false;
        session()->flash('education_notice', 'ماژول ذخیره شد.');
    }

    public function saveChapter(EducationContentService $content): void
    {
        $data = $this->validate([
            'chapterTitle' => 'required|string|max:180',
            'chapterModuleId' => 'required|integer|exists:edu_modules,id',
            'chapterPrice' => 'nullable|numeric|min:0',
            'chapterPublished' => 'boolean',
        ]);
        $content->saveChapter([
            'module_id' => $data['chapterModuleId'],
            'title' => $data['chapterTitle'],
            'price' => $data['chapterPrice'] ?? 0,
            'is_published' => $data['chapterPublished'] ?? false,
            'sale_enabled' => true,
        ]);
        $this->reset(['chapterTitle']);
        $this->showChapterForm = false;
        session()->flash('education_notice', 'فصل ذخیره شد.');
    }

    public function saveVideo(EducationContentService $content): void
    {
        if ($this->rejectIfUploadFailed('videoFile')) {
            return;
        }
        $data = $this->validate([
            'videoTitle' => 'required|string|max:180',
            'videoChapterId' => 'required|integer|exists:edu_chapters,id',
            'videoPrice' => 'nullable|numeric|min:0',
            'videoDuration' => 'nullable|integer|min:0|max:86400',
            'provider' => 'required|in:local,external',
            'external_url' => 'nullable|string|max:2000',
            'external_provider' => 'nullable|string|max:80',
            'playback_type' => 'required|in:file,embed',
            'videoFree' => 'boolean',
            'allowDownload' => 'boolean',
            'videoPublished' => 'boolean',
            'videoFile' => 'nullable|file|max:'.education_upload_max_kilobytes(),
        ], [
            'videoFile.max' => education_upload_too_large_message(),
        ]);
        $content->saveVideo([
            'chapter_id' => $data['videoChapterId'],
            'title' => $data['videoTitle'],
            'price' => $data['videoPrice'] ?? 0,
            'duration_seconds' => $data['videoDuration'] ?? 0,
            'provider' => $data['provider'],
            'external_url' => $data['external_url'] ?? null,
            'external_provider' => $data['external_provider'] ?? null,
            'playback_type' => $data['playback_type'],
            'is_free' => $data['videoFree'] ?? false,
            'allow_download' => $data['allowDownload'] ?? false,
            'is_published' => $data['videoPublished'] ?? false,
            'sale_enabled' => true,
            'file' => $this->videoFile,
        ]);
        $this->reset(['videoTitle', 'external_url', 'videoFile']);
        $this->showVideoForm = false;
        session()->flash('education_notice', 'ویدئو ذخیره شد.');
    }

    public function mapSoftware(EducationContentService $content): void
    {
        $data = $this->validate([
            'mapModuleId' => 'required|integer|exists:edu_modules,id',
            'pricingModuleId' => 'required|integer|exists:pricing_modules,id',
        ]);
        $content->mapSoftware(Module::query()->findOrFail($data['mapModuleId']), (int) $data['pricingModuleId']);
        $this->showMapForm = false;
        session()->flash('education_notice', 'اتصال به ماژول نرم‌افزار ذخیره شد و سفارش‌های پرداخت‌شده همگام شدند.');
    }

    public function unmap(int $id, EducationContentService $content): void
    {
        $content->unmapSoftware(SoftwareMapping::query()->findOrFail($id));
    }

    public function deleteModule(int $id, EducationContentService $content): void
    {
        $content->deleteModule(Module::query()->findOrFail($id));
    }

    public function deleteChapter(int $id, EducationContentService $content): void
    {
        $content->deleteChapter(Chapter::query()->findOrFail($id));
    }

    public function deleteVideo(int $id, EducationContentService $content): void
    {
        $content->deleteVideo(Video::query()->findOrFail($id));
    }

    public function render()
    {
        $this->course->load(['modules.chapters.videos.files', 'modules.softwareMappings.pricingModule']);

        return view('education::admin.structure', [
            'pricingModules' => PricingModule::query()->with('plan:id,name')->orderBy('name')->limit(300)->get(),
        ])->layout('admin.layouts.master');
    }
}

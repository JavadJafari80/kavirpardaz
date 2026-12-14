<?php

namespace Packages\Education\Http\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use Packages\Education\Http\Livewire\Concerns\GuardsEducationAdmin;
use Packages\Education\Http\Livewire\Concerns\ReportsVideoUploadFailure;
use Packages\Education\Models\Course;
use Packages\Education\Models\Module;
use Packages\Education\Models\Video;
use Packages\Education\Services\EducationContentService;
use Packages\Education\Services\Video\ExternalUrlProvider;

class Videos extends Component
{
    use GuardsEducationAdmin;
    use ReportsVideoUploadFailure, WithFileUploads {
        ReportsVideoUploadFailure::_uploadErrored insteadof WithFileUploads;
    }
    public $courseId = '';

    public $moduleId = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $description = '';

    public int $duration_seconds = 0;

    public int $sort_order = 0;

    public bool $is_published = false;

    public bool $is_free = false;

    public bool $allow_download = false;

    public string $source = 'upload';

    public string $external_url = '';

    public $file;

    public $cover;

    public function mount(): void
    {
        $courseId = (int) request()->query('course');
        $moduleId = (int) request()->query('module');
        if ($courseId > 0 && Course::query()->whereKey($courseId)->exists()) {
            $this->courseId = $courseId;
        }
        if ($moduleId > 0 && Module::query()->where('course_id', $this->courseId)->whereKey($moduleId)->exists()) {
            $this->moduleId = $moduleId;
        }
    }

    public function updatedCourseId(): void
    {
        $this->moduleId = '';
        $this->cancel();
    }

    public function updatedModuleId(): void
    {
        $this->cancel();
    }

    public function openCreate(): void
    {
        $this->cancel();
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->reset(['editingId', 'title', 'description', 'file', 'cover']);
        $this->reset(['editingId', 'title', 'description', 'file', 'cover', 'uploadError', 'external_url']);
        $this->sort_order = 0;
        $this->is_published = false;
        $this->is_free = false;
        $this->allow_download = false;
        $this->source = 'upload';
        $this->showForm = false;
    }

    public function edit(int $id): void
    {
        $video = $this->selectedVideo($id);
        $this->showForm = true;
        $this->editingId = $video->id;
        $this->title = $video->title;
        $this->description = (string) $video->description;
        $this->duration_seconds = (int) $video->duration_seconds;
        $this->sort_order = (int) $video->sort_order;
        $this->is_published = (bool) $video->is_published;
        $this->is_free = (bool) $video->is_free;
        $this->allow_download = (bool) $video->allow_download;
        $this->source = $video->provider === 'external' ? 'link' : 'upload';
        $this->external_url = (string) $video->external_url;
    }

    public function save(EducationContentService $content, ExternalUrlProvider $external): void
    {
        if ($this->source !== 'link' && $this->rejectIfUploadFailed('file')) {
            return;
        }
        $module = $this->selectedModule();
        $video = $this->editingId ? $this->selectedVideo($this->editingId) : null;
        $max = education_upload_max_kilobytes();
        $rules = [
            'title' => 'required|string|max:180',
            'description' => 'nullable|string|max:20000',
            'duration_seconds' => 'integer|min:0|max:86400',
            'sort_order' => 'integer|min:0|max:9999',
            'is_published' => 'boolean',
            'is_free' => 'boolean',
            'allow_download' => 'boolean',
            'source' => 'required|in:upload,link',
            'cover' => 'nullable|image|max:4096',
        ];
        if ($this->source === 'link') {
            $rules['external_url'] = 'required|string|max:2000';
        } else {
            $rules['file'] = 'nullable|file|mimetypes:video/mp4,video/webm,video/quicktime|max:'.$max;
        }
        $data = $this->validate($rules, [
            'file.max' => education_upload_too_large_message(),
            'file.mimetypes' => 'فرمت ویدیو مجاز نیست. فقط MP4، WebM و MOV پذیرفته می‌شود.',
            'external_url.required' => 'لینک ویدیو را وارد کنید.',
        ]);
        $payload = [
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'duration_seconds' => $data['duration_seconds'] ?? 0,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_published' => $data['is_published'] ?? false,
            'is_free' => $data['is_free'] ?? false,
            'allow_download' => ($data['is_free'] ?? false) && ($data['allow_download'] ?? false),
            'price' => 0,
            'sale_enabled' => false,
            'provider' => 'local',
            'playback_type' => 'file',
            'file' => $this->source === 'link' ? null : $this->file,
            'cover' => $this->cover,
        ];
        if ($this->source === 'link') {
            $prepared = $external->prepare($data['external_url']);
            $payload['provider'] = 'external';
            $payload['external_url'] = $prepared['url'];
            $payload['external_provider'] = $prepared['provider'];
            $payload['playback_type'] = $prepared['playback_type'];
        }
        $content->placeVideo($module, $payload, $video);
        $this->cancel();
        session()->flash('education_notice', 'ویدیو ذخیره شد.');
    }

    public function delete(int $id, EducationContentService $content): void
    {
        $content->deleteVideo($this->selectedVideo($id));
        session()->flash('education_notice', 'ویدیو حذف شد.');
    }

    public function move(int $id, int $direction, EducationContentService $content): void
    {
        $content->moveVideo($this->selectedVideo($id), $direction);
    }

    public function render()
    {
        $course = $this->courseId ? Course::query()->find($this->courseId) : null;
        $modules = $course ? $course->modules()->orderBy('sort_order')->orderBy('title')->get() : collect();
        $module = $this->moduleId
            ? $modules->firstWhere('id', (int) $this->moduleId)
            : null;
        $videos = $module
            ? Video::query()
                ->whereHas('chapter', fn ($query) => $query->where('module_id', $module->id))
                ->with('chapter:id,module_id,title')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
            : collect();

        return view('education::admin.videos', [
            'courses' => Course::query()->orderBy('sort_order')->orderBy('title')->get(),
            'course' => $course,
            'modules' => $modules,
            'module' => $module,
            'videos' => $videos,
        ])->layout('admin.layouts.master');
    }

    private function selectedModule(): Module
    {
        return Module::query()
            ->where('course_id', $this->courseId)
            ->findOrFail($this->moduleId);
    }

    private function selectedVideo(int $id): Video
    {
        $module = $this->selectedModule();

        return Video::query()
            ->whereHas('chapter', fn ($query) => $query->where('module_id', $module->id))
            ->findOrFail($id);
    }
}

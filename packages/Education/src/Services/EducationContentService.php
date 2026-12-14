<?php

namespace Packages\Education\Services;

use App\Helpers\GeneralHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Packages\Education\Models\Bundle;
use Packages\Education\Models\Category;
use Packages\Education\Models\Chapter;
use Packages\Education\Models\Course;
use Packages\Education\Models\Module;
use Packages\Education\Models\SoftwareMapping;
use Packages\Education\Models\Video;
use Packages\Education\Models\VideoAttachment;
use Packages\Education\Services\Video\ExternalUrlProvider;
use Packages\Education\Services\Video\VideoProviderManager;

class EducationContentService
{
    public function __construct(
        private VideoProviderManager $providers,
        private ExternalUrlProvider $external,
        private CourseStatsService $stats,
        private SoftwarePurchaseIntegrationService $software,
    ) {}

    public function saveCategory(array $data, ?Category $category = null): Category
    {
        $category ??= new Category();
        $slug = $this->uniqueSlug($data['slug'] ?? $data['name'], Category::class, $category->id);

        $category->fill([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        if (($data['image'] ?? null) instanceof UploadedFile) {
            $category->image_path = $this->storeImage($data['image'], $category->image_path);
        }
        $category->save();

        return $category;
    }

    public function saveCourse(array $data, ?Course $course = null): Course
    {
        $course ??= new Course();
        $course->fill($this->saleAttributes($data, [
            'category_id' => ($data['category_id'] ?? null) ?: null,
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($data['slug'] ?? $data['title'], Course::class, $course->id),
            'module_source' => $data['module_source'] ?? ($course->module_source ?: Course::SOURCE_MANUAL),
            'excerpt' => $data['excerpt'] ?? null,
            'description' => $data['description'] ?? null,
            'instructor_name' => $data['instructor_name'] ?? null,
            'level' => $data['level'] ?? 'all',
            'is_published' => (bool) ($data['is_published'] ?? false),
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'discount_percent' => ($data['discount_percent'] ?? '') === '' ? null : $data['discount_percent'],
        ]));
        if (($data['cover'] ?? null) instanceof UploadedFile) {
            $course->cover_path = $this->storeImage($data['cover'], $course->cover_path);
        }
        if (($data['banner'] ?? null) instanceof UploadedFile) {
            $course->banner_path = $this->storeImage($data['banner'], $course->banner_path);
        }
        $course->save();
        $this->syncIntroVideo($course, $data);

        return $course;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncIntroVideo(Course $course, array $data): void
    {
        if (! array_key_exists('intro_video_id', $data)) {
            return;
        }

        $videoId = (int) ($data['intro_video_id'] ?: 0);
        if ($videoId <= 0) {
            $course->update(['intro_video_id' => null]);

            return;
        }

        $video = Video::query()->with('chapter.module')->find($videoId);
        $ownerId = (int) ($video?->chapter?->module?->course_id ?? 0);
        if (! $video || $ownerId !== (int) $course->id) {
            throw ValidationException::withMessages([
                'intro_video_id' => 'ویدیوی معرفی باید از ویدیوهای همین دوره انتخاب شود.',
            ]);
        }

        $video->update([
            'is_free' => true,
            'price' => 0,
            'price_on_request' => false,
        ]);
        $course->update(['intro_video_id' => $video->id]);
    }

    public function saveModule(array $data, ?Module $module = null): Module
    {
        $module ??= new Module();
        $course = Course::query()->findOrFail($data['course_id']);
        $module->fill($this->saleAttributes($data, [
            'course_id' => $course->id,
            'catalog_product_id' => $data['catalog_product_id'] ?? $module->catalog_product_id,
            'title' => $data['title'],
            'slug' => $this->uniqueModuleSlug($data['slug'] ?? $data['title'], (int) $course->id, $module->id),
            'description' => $data['description'] ?? null,
            'is_published' => (bool) ($data['is_published'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]));
        if (($data['image'] ?? null) instanceof UploadedFile) {
            $module->image_path = $this->storeImage($data['image'], $module->image_path);
        }
        $module->save();
        $this->stats->refresh($course);

        return $module;
    }

    public function saveChapter(array $data, ?Chapter $chapter = null): Chapter
    {
        $chapter ??= new Chapter();
        $module = Module::query()->findOrFail($data['module_id']);
        $chapter->fill($this->saleAttributes($data, [
            'module_id' => $module->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'is_published' => (bool) ($data['is_published'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]));
        $chapter->save();
        $this->stats->refresh($module->course);

        return $chapter;
    }

    public function saveVideo(array $data, ?Video $video = null): Video
    {
        $provider = (string) ($data['provider'] ?? 'local');
        $this->providers->assertProvider($provider);
        if ($provider === 'external') {
            $this->external->assertUrl($data['external_url'] ?? null);
        }

        $video ??= new Video();
        $chapter = Chapter::query()->findOrFail($data['chapter_id']);
        $willPublish = (bool) ($data['is_published'] ?? false);
        $hasNewFile = ($data['file'] ?? null) instanceof UploadedFile;
        if ($provider === 'local' && $willPublish && ! $hasNewFile && ! $video->exists) {
            throw ValidationException::withMessages(['file' => education_upload_missing_message()]);
        }
        if ($provider === 'local' && $willPublish && ! $hasNewFile && $video->exists && ! $video->currentFile()) {
            throw ValidationException::withMessages(['file' => education_upload_missing_message()]);
        }
        $video->fill($this->saleAttributes($data, [
            'chapter_id' => $chapter->id,
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($data['slug'] ?? $data['title'], Video::class, $video->id),
            'description' => $data['description'] ?? null,
            'duration_seconds' => (int) ($data['duration_seconds'] ?? 0),
            'provider' => $provider,
            'external_provider' => $provider === 'external' ? ($data['external_provider'] ?? null) : null,
            'external_url' => $provider === 'external' ? $data['external_url'] : null,
            'playback_type' => $data['playback_type'] ?? 'file',
            'allow_download' => (bool) ($data['allow_download'] ?? false),
            'is_published' => (bool) ($data['is_published'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
        ]));
        if (($data['cover'] ?? null) instanceof UploadedFile) {
            $video->cover_path = $this->storeImage($data['cover'], $video->cover_path);
        }
        $video->save();

        if ($provider === 'local' && ($data['file'] ?? null) instanceof UploadedFile) {
            $this->providers->storeLocal($video, $data['file']);
        }
        if (($data['attachment'] ?? null) instanceof UploadedFile) {
            $this->storeAttachment($video, $data['attachment'], (string) ($data['attachment_title'] ?? 'فایل پیوست'));
        }

        $chapter->load('module.course');
        if ($chapter->module?->course) {
            $this->stats->refresh($chapter->module->course);
        }

        return $video->fresh();
    }

    public function saveBundle(array $data, ?Bundle $bundle = null): Bundle
    {
        $ids = array_values(array_unique(array_map('intval', $data['module_ids'] ?? [])));
        if ($ids === []) {
            throw ValidationException::withMessages(['module_ids' => 'حداقل یک ماژول برای مجموعه انتخاب کنید.']);
        }
        if (Module::query()->whereIn('id', $ids)->count() !== count($ids)) {
            throw ValidationException::withMessages(['module_ids' => 'برخی ماژول‌های انتخاب‌شده وجود ندارند.']);
        }

        $bundle ??= new Bundle();
        $bundle->fill($this->saleAttributes($data, [
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($data['slug'] ?? $data['title'], Bundle::class, $bundle->id),
            'description' => $data['description'] ?? null,
            'is_published' => (bool) ($data['is_published'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]));
        $bundle->save();
        $bundle->modules()->sync($ids);

        return $bundle;
    }

    public function mapSoftware(Module $module, int $pricingModuleId): SoftwareMapping
    {
        $taken = SoftwareMapping::query()
            ->where('pricing_module_id', $pricingModuleId)
            ->where('module_id', '!=', $module->id)
            ->exists();
        if ($taken) {
            throw ValidationException::withMessages([
                'pricing_module_id' => 'این ماژول نرم‌افزاری قبلاً به آموزش دیگری وصل شده است.',
            ]);
        }

        $mapping = SoftwareMapping::query()->firstOrCreate([
            'module_id' => $module->id,
            'pricing_module_id' => $pricingModuleId,
        ]);
        $this->software->backfillPaidOrders();

        return $mapping;
    }

    public function lessonChapter(Module $module): Chapter
    {
        $existing = Chapter::query()
            ->where('module_id', $module->id)
            ->where('description', Chapter::MODULE_VIDEOS)
            ->first();
        if ($existing) {
            return $existing;
        }

        return $this->saveChapter([
            'module_id' => $module->id,
            'title' => $module->title,
            'description' => Chapter::MODULE_VIDEOS,
            'is_published' => true,
            'sale_enabled' => false,
            'price' => 0,
        ]);
    }

    public function placeVideo(Module $module, array $data, ?Video $video = null): Video
    {
        if ($video && (int) $video->chapter?->module_id !== (int) $module->id) {
            throw ValidationException::withMessages(['module' => 'این ویدیو متعلق به ماژول دیگری است.']);
        }
        $data['chapter_id'] = $video?->chapter_id ?: $this->lessonChapter($module)->id;
        $data['provider'] = $data['provider'] ?? 'local';
        $data['playback_type'] = $data['playback_type'] ?? 'file';
        if (empty($data['is_free'])) {
            $data['allow_download'] = false;
        }

        return $this->saveVideo($data, $video);
    }

    public function adoptPricingModule(Course $course, int $pricingModuleId): Module
    {
        if ($course->module_source !== Course::SOURCE_SEPIDAR) {
            throw ValidationException::withMessages(['course' => 'این دوره از فهرست ماژول‌های سپیدار انتخاب نمی‌کند.']);
        }

        $pricing = \Packages\Pricing\Models\PricingModule::query()
            ->active()
            ->whereKey($pricingModuleId)
            ->whereHas('plan.product', fn ($query) => $query
                ->where('calculator_type', \Packages\Catalog\Models\Product::CALCULATOR_MODULE)
                ->where('is_active', true))
            ->first();
        if (! $pricing) {
            throw ValidationException::withMessages(['pricing_module_id' => 'این شناسه جزو ماژول‌های فعال سپیدار نیست.']);
        }

        $mapping = SoftwareMapping::query()->where('pricing_module_id', $pricing->id)->first();
        if ($mapping) {
            $module = $mapping->module()->first();
            if (! $module || (int) $module->course_id !== (int) $course->id) {
                throw ValidationException::withMessages(['pricing_module_id' => 'این ماژول نرم‌افزاری قبلاً به آموزش دیگری وصل شده است.']);
            }

            return $module;
        }

        $module = $this->saveModule([
            'course_id' => $course->id,
            'title' => $pricing->name,
            'description' => $pricing->description,
            'price' => 0,
            'price_on_request' => true,
            'sale_enabled' => true,
            'is_published' => false,
        ]);
        $this->mapSoftware($module, (int) $pricing->id);

        return $module->fresh('softwareMappings');
    }

    public function adoptDashtProduct(Course $course, int $productId): Module
    {
        if ($course->module_source !== Course::SOURCE_DASHT) {
            throw ValidationException::withMessages(['course' => 'این دوره نسخه دشت انتخاب نمی‌کند.']);
        }

        $product = \Packages\Catalog\Models\Product::query()
            ->whereKey($productId)
            ->where('calculator_type', \Packages\Catalog\Models\Product::CALCULATOR_DASHT)
            ->where('is_active', true)
            ->first();
        if (! $product) {
            throw ValidationException::withMessages(['catalog_product_id' => 'این نسخه دشت در کاتالوگ فعال نیست.']);
        }

        $existing = Module::query()
            ->where('course_id', $course->id)
            ->where('catalog_product_id', $product->id)
            ->first();
        if ($existing) {
            return $existing;
        }

        return $this->saveModule([
            'course_id' => $course->id,
            'catalog_product_id' => $product->id,
            'title' => $product->name,
            'price' => 0,
            'price_on_request' => true,
            'sale_enabled' => true,
            'is_published' => false,
        ]);
    }

    public function moveVideo(Video $video, int $direction): void
    {
        $neighbors = Video::query()
            ->where('chapter_id', $video->chapter_id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->values();
        $index = $neighbors->search(fn (Video $row) => (int) $row->id === (int) $video->id);
        $swap = $neighbors->get($index + ($direction < 0 ? -1 : 1));
        if ($index === false || ! $swap) {
            return;
        }
        $current = (int) $video->sort_order;
        $video->update(['sort_order' => (int) $swap->sort_order]);
        $swap->update(['sort_order' => $current]);
    }

    public function unmapSoftware(SoftwareMapping $mapping): void
    {
        $mapping->delete();
    }

    public function deleteCategory(Category $category): void
    {
        $category->delete();
    }

    public function deleteCourse(Course $course): void
    {
        $course->delete();
    }

    public function deleteModule(Module $module): void
    {
        $course = $module->course;
        $module->delete();
        if ($course) {
            $this->stats->refresh($course);
        }
    }

    public function deleteChapter(Chapter $chapter): void
    {
        $course = $chapter->module?->course;
        $chapter->delete();
        if ($course) {
            $this->stats->refresh($course);
        }
    }

    public function deleteVideo(Video $video): void
    {
        $course = $video->chapter?->module?->course;
        $video->delete();
        if ($course) {
            $this->stats->refresh($course);
        }
    }

    /**
     * @param  array<string, mixed>  $base
     * @return array<string, mixed>
     */
    private function saleAttributes(array $data, array $base): array
    {
        $sale = [
            'sale_starts_at' => ($data['sale_starts_at'] ?? null) ?: null,
            'sale_ends_at' => ($data['sale_ends_at'] ?? null) ?: null,
            'is_free' => (bool) ($data['is_free'] ?? false),
            'sale_enabled' => (bool) ($data['sale_enabled'] ?? true),
            'price_on_request' => (bool) ($data['price_on_request'] ?? false),
        ];
        if (array_key_exists('price', $data)) {
            $sale['price'] = $data['price'] ?? 0;
        }
        if (array_key_exists('sale_price', $data)) {
            $sale['sale_price'] = ($data['sale_price'] ?? '') === '' ? null : $data['sale_price'];
        }

        return array_merge($base, $sale);
    }

    private function uniqueSlug(string $value, string $modelClass, ?int $ignoreId): string
    {
        $base = GeneralHelper::slugify($value) ?: 'item';
        $slug = $base;
        $i = 2;
        while ($modelClass::query()->where('slug', $slug)->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    private function uniqueModuleSlug(string $value, int $courseId, ?int $ignoreId): string
    {
        $base = GeneralHelper::slugify($value) ?: 'module';
        $slug = $base;
        $i = 2;
        while (Module::query()->where('course_id', $courseId)->where('slug', $slug)->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    private function storeImage(UploadedFile $file, ?string $previous): string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath()) ?: '';
        if (! in_array($mime, config('education.upload.image_mimes', []), true)) {
            throw ValidationException::withMessages(['image' => 'تصویر باید JPG، PNG یا WebP باشد.']);
        }
        $extension = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $disk = (string) config('education.storage.public_disk', 'public');
        $directory = trim((string) config('education.storage.public_directory', 'education/covers'), '/');
        $path = $file->storeAs($directory, (string) Str::uuid().'.'.$extension, $disk);
        if ($previous) {
            Storage::disk($disk)->delete($previous);
        }

        return $path;
    }

    private function storeAttachment(Video $video, UploadedFile $file, string $title): VideoAttachment
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath()) ?: '';
        if (! in_array($mime, config('education.upload.attachment_mimes', []), true)) {
            throw ValidationException::withMessages(['attachment' => 'فرمت فایل پیوست مجاز نیست.']);
        }
        $disk = (string) config('education.storage.disk', 'local');
        $path = $file->storeAs(
            trim((string) config('education.storage.directory', 'education/private'), '/').'/attachments',
            (string) Str::uuid().'.bin',
            $disk
        );

        return $video->attachments()->create([
            'title' => $title,
            'disk' => $disk,
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 180, ''),
            'mime' => $mime,
            'size_bytes' => $file->getSize() ?: 0,
        ]);
    }
}

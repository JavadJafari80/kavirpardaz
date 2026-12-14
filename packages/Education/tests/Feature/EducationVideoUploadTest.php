<?php

namespace Packages\Education\Tests\Feature;

use App\Models\AdminSection;
use App\Models\AdminSubsection;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Packages\Education\Http\Livewire\Admin\Videos;
use Packages\Education\Models\Course;
use Packages\Education\Models\Module;
use Packages\Education\Models\Video;
use Packages\Education\Models\VideoFile;
use Tests\TestCase;

class EducationVideoUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_video_sizes_follow_the_php_ceiling_and_stay_private(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $admin = $this->admin();
        $course = $this->course($admin);
        $module = $this->module($admin, $course);
        $limit = education_upload_max_kilobytes();
        $this->assertGreaterThan(20 * 1024, $limit);

        foreach ([5, 13, 20] as $megabytes) {
            $title = 'ویدیوی '.$megabytes.' مگابایت';
            $this->upload($admin, $course, $module, $title, $megabytes * 1024 * 1024)
                ->assertHasNoErrors();
            $video = Video::query()->where('title', $title)->firstOrFail();
            $file = $video->currentFile();
            $this->assertNotNull($file);
            $this->assertGreaterThanOrEqual($megabytes * 1024 * 1024, $file->size_bytes);
            $this->assertStringStartsWith('education/private/', $file->path);
            $this->assertSame('local', $file->disk);
            Storage::disk('local')->assertExists($file->path);
        }
        $this->assertSame([], Storage::disk('public')->allFiles());

        $ceilingTitle = 'ویدیوی سقف مجاز';
        $this->upload($admin, $course, $module, $ceilingTitle, $limit * 1024)
            ->assertHasNoErrors()
            ->assertDontSee('education/private');
        $ceiling = Video::query()->where('title', $ceilingTitle)->firstOrFail();
        $this->assertGreaterThanOrEqual($limit * 1024, $ceiling->currentFile()->size_bytes);
        Storage::disk('local')->assertExists($ceiling->currentFile()->path);

        $before = Video::query()->count();
        $filesBefore = VideoFile::query()->count();
        $rejected = $this->upload($admin, $course, $module, 'ویدیوی بیش از سقف', ($limit * 1024) + 1024);
        $rejected->assertHasErrors('file');
        $this->assertSame([education_upload_too_large_message()], $rejected->errors()->get('file'));
        $rejected->call('save')->assertHasErrors('file');
        $this->assertSame([education_upload_too_large_message()], $rejected->errors()->get('file'));
        $this->assertSame($before, Video::query()->count());
        $this->assertSame($filesBefore, VideoFile::query()->count());
        $this->assertNull(Video::query()->where('title', 'ویدیوی بیش از سقف')->first());

        $missing = Livewire::actingAs($admin)->test(Videos::class)
            ->set('courseId', $course->id)
            ->set('moduleId', $module->id)
            ->call('openCreate')
            ->set('title', 'بدون فایل')
            ->set('is_published', true)
            ->call('save');
        $missing->assertHasErrors('file');
        $this->assertSame([education_upload_missing_message()], $missing->errors()->get('file'));
        $this->assertNull(Video::query()->where('title', 'بدون فایل')->first());

        $replace = Video::query()->where('title', 'ویدیوی 5 مگابایت')->firstOrFail();
        $oldPath = $replace->currentFile()->path;
        $this->upload($admin, $course, $module, 'جایگزین نمی‌شود', 5 * 1024 * 1024, $replace->id)
            ->assertHasNoErrors();
        $replace->refresh();
        $this->assertNotSame($oldPath, $replace->currentFile()->path);
        $this->assertSame(1, VideoFile::query()->where('video_id', $replace->id)->where('is_current', true)->count());
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($replace->currentFile()->path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_published_video_can_be_saved_from_a_link_without_a_file(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $course = $this->course($admin);
        $module = $this->module($admin, $course);

        Livewire::actingAs($admin)->test(Videos::class)
            ->set('courseId', $course->id)
            ->set('moduleId', $module->id)
            ->call('openCreate')
            ->set('title', 'ویدیوی لینکی')
            ->set('is_published', true)
            ->set('source', 'link')
            ->set('external_url', 'https://www.youtube.com/watch?v=abc123XYZ_9')
            ->call('save')
            ->assertHasNoErrors();

        $video = Video::query()->where('title', 'ویدیوی لینکی')->firstOrFail();
        $this->assertSame('external', $video->provider);
        $this->assertSame('embed', $video->playback_type);
        $this->assertSame('https://www.youtube.com/embed/abc123XYZ_9', $video->external_url);
        $this->assertNull($video->currentFile());
        $this->assertSame([], Storage::disk('local')->allFiles());

        Livewire::actingAs($admin)->test(Videos::class)
            ->set('courseId', $course->id)
            ->set('moduleId', $module->id)
            ->call('openCreate')
            ->set('title', 'فایل مستقیم')
            ->set('is_published', true)
            ->set('source', 'link')
            ->set('external_url', 'https://cdn.example.com/lesson.mp4')
            ->call('save')
            ->assertHasNoErrors();

        $file = Video::query()->where('title', 'فایل مستقیم')->firstOrFail();
        $this->assertSame('file', $file->playback_type);
        $this->assertSame('https://cdn.example.com/lesson.mp4', $file->external_url);
    }

    private function upload(User $admin, Course $course, Module $module, string $title, int $bytes, ?int $videoId = null): \Livewire\Features\SupportTesting\Testable
    {
        $component = Livewire::actingAs($admin)->test(Videos::class)
            ->set('courseId', $course->id)
            ->set('moduleId', $module->id);
        if ($videoId) {
            $component->call('edit', $videoId);
        } else {
            $component->call('openCreate')->set('title', $title)->set('is_published', true);
        }

        return $component->set('file', $this->mp4($title.'.mp4', $bytes))->call('save');
    }

    private function course(User $admin): Course
    {
        Livewire::actingAs($admin)->test(\Packages\Education\Http\Livewire\Admin\Courses::class)
            ->call('openCreate')
            ->set('title', 'دوره آپلود')
            ->set('module_source', Course::SOURCE_MANUAL)
            ->set('is_published', true)
            ->call('save')
            ->assertHasNoErrors();

        return Course::query()->where('title', 'دوره آپلود')->firstOrFail();
    }

    private function module(User $admin, Course $course): Module
    {
        Livewire::actingAs($admin)->test(\Packages\Education\Http\Livewire\Admin\Modules::class)
            ->set('courseId', $course->id)
            ->call('openCreate')
            ->set('title', 'ماژول آپلود')
            ->set('price', 100)
            ->set('sale_enabled', true)
            ->set('is_published', true)
            ->call('save')
            ->assertHasNoErrors();

        return Module::query()->where('title', 'ماژول آپلود')->firstOrFail();
    }

    private function mp4(string $name, int $bytes): File
    {
        $tmp = tmpfile();
        $header = hex2bin('00000018667479706d703432000000006d70343269736f6d');
        fwrite($tmp, $header);
        if ($bytes > strlen($header)) {
            ftruncate($tmp, $bytes);
        }
        $file = new File($name, $tmp);
        $file->mimeType('video/mp4');

        return $file;
    }

    private function admin(): User
    {
        $role = Role::query()->create(['role_name' => 'مدیر آپلود', 'role_type' => 'admin']);
        $section = AdminSection::query()->create(['name' => 'آموزش‌های ویدیویی', 'icon' => 'fas fa-graduation-cap']);
        $subsection = AdminSubsection::query()->create([
            'name' => 'داشبورد آموزش',
            'link' => '/admin/education',
            'icon' => 'fas fa-chart-pie',
            'section_id' => $section->id,
        ]);
        $subsection->roles()->attach($role->id);
        $user = User::factory()->create();
        $user->roles()->attach($role->id);

        return $user;
    }
}

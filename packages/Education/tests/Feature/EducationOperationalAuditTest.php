<?php

namespace Packages\Education\Tests\Feature;

use App\Models\AdminSection;
use App\Models\AdminSubsection;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Packages\Catalog\Models\Product;
use Packages\Education\Http\Livewire\Admin\Courses;
use Packages\Education\Http\Livewire\Admin\Modules;
use Packages\Education\Http\Livewire\Admin\Videos;
use Packages\Education\Models\Course;
use Packages\Education\Models\Entitlement;
use Packages\Education\Models\Module;
use Packages\Education\Models\Video;
use Packages\Education\Models\VideoFile;
use Packages\Education\Services\EducationCheckoutService;
use Packages\Education\Services\EducationFulfillmentService;
use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingPlan;
use Packages\Sales\Models\Order;
use Tests\TestCase;

class EducationOperationalAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_operates_courses_modules_videos_and_publish_state(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $this->get('/admin/education')->assertRedirect();

        $created = Livewire::actingAs($admin)->test(Courses::class)
            ->call('openCreate')
            ->set('title', 'ممیزی سپیدار')
            ->set('module_source', Course::SOURCE_SEPIDAR)
            ->set('description', 'توضیح ممیزی')
            ->set('is_published', true)
            ->call('save');
        $created->assertHasNoErrors();
        $course = Course::query()->where('title', 'ممیزی سپیدار')->firstOrFail();
        $this->assertSame(Course::SOURCE_SEPIDAR, $course->module_source);
        $this->assertTrue($course->is_published);

        Livewire::actingAs($admin)->test(Courses::class)
            ->call('edit', $course->id)
            ->set('title', 'ممیزی سپیدار ویرایش‌شده')
            ->set('is_published', false)
            ->call('save')
            ->assertHasNoErrors();
        $course->refresh();
        $this->assertSame('ممیزی سپیدار ویرایش‌شده', $course->title);
        $this->assertFalse($course->is_published);
        $this->get(route('education.courses.show', ['course' => $course->slug]))->assertNotFound();

        Livewire::actingAs($admin)->test(Courses::class)
            ->call('edit', $course->id)
            ->set('is_published', true)
            ->call('save')
            ->assertHasNoErrors();

        $pricing = $this->pricingModule('حسابداری واقعی');
        Livewire::actingAs($admin)->test(Modules::class)
            ->set('courseId', $course->id)
            ->set('pricingModuleId', $pricing->id)
            ->call('adoptPricing')
            ->assertHasNoErrors();
        $module = Module::query()->where('course_id', $course->id)->firstOrFail();
        $this->assertSame($pricing->id, (int) $module->softwareMappings()->value('pricing_module_id'));

        Livewire::actingAs($admin)->test(Modules::class)
            ->set('courseId', $course->id)
            ->call('edit', $module->id)
            ->set('price', 320)
            ->set('price_on_request', false)
            ->set('sale_enabled', true)
            ->set('is_published', true)
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('320.00', number_format((float) $module->fresh()->price, 2, '.', ''));

        $dashtCourse = $this->saveCourse($admin, 'ممیزی دشت', Course::SOURCE_DASHT);
        $edition = $this->dashtProduct('دشت لوازم یدکی ممیزی');
        Livewire::actingAs($admin)->test(Modules::class)
            ->set('courseId', $dashtCourse->id)
            ->set('catalogProductId', $edition->id)
            ->call('adoptDasht')
            ->assertHasNoErrors();
        $this->assertSame($edition->id, (int) Module::query()->where('course_id', $dashtCourse->id)->value('catalog_product_id'));

        $cloud = $this->saveCourse($admin, 'ممیزی سپیدار ابری', Course::SOURCE_MANUAL);
        $rahkaran = $this->saveCourse($admin, 'ممیزی راهکاران', Course::SOURCE_MANUAL);
        Livewire::actingAs($admin)->test(Modules::class)
            ->set('courseId', $cloud->id)
            ->call('openCreate')
            ->set('title', 'ماژول فروش ابری')
            ->set('price', 150)
            ->set('is_published', true)
            ->call('save')
            ->assertHasNoErrors();
        Livewire::actingAs($admin)->test(Modules::class)
            ->set('courseId', $rahkaran->id)
            ->call('openCreate')
            ->set('title', 'ماژول مالی راهکاران')
            ->set('price', 180)
            ->set('is_published', true)
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame(0, Module::query()->where('title', 'ماژول فروش ابری')->firstOrFail()->softwareMappings()->count());
        $this->assertNull(Module::query()->where('title', 'ماژول مالی راهکاران')->value('catalog_product_id'));

        $firstFile = $this->mp4('intro.mp4');
        $secondFile = $this->mp4('lesson.mp4');
        Livewire::actingAs($admin)->test(Videos::class)
            ->set('courseId', $course->id)
            ->set('moduleId', $module->id)
            ->call('openCreate')
            ->set('title', 'آشنایی رایگان')
            ->set('is_free', true)
            ->set('is_published', true)
            ->set('file', $firstFile)
            ->call('save')
            ->assertHasNoErrors()
            ->call('openCreate')
            ->set('title', 'ثبت سند پولی')
            ->set('is_free', false)
            ->set('is_published', true)
            ->set('sort_order', 2)
            ->set('file', $secondFile)
            ->call('save')
            ->assertHasNoErrors();

        $videos = Video::query()->whereHas('chapter', fn ($query) => $query->where('module_id', $module->id))->orderBy('sort_order')->get();
        $this->assertCount(2, $videos);
        $this->assertTrue($videos[0]->is_free);
        $this->assertFalse($videos[1]->is_free);
        $this->assertFalse($videos[1]->allow_download);
        $originalPath = $videos[1]->currentFile()->path;
        $this->assertStringStartsWith('education/private/', $originalPath);
        Storage::disk('local')->assertExists($originalPath);

        $replacement = $this->mp4('replaced.mp4');
        Livewire::actingAs($admin)->test(Videos::class)
            ->set('courseId', $course->id)
            ->set('moduleId', $module->id)
            ->call('edit', $videos[1]->id)
            ->set('file', $replacement)
            ->call('save')
            ->assertHasNoErrors();
        $replaced = $videos[1]->fresh();
        $this->assertNotSame($originalPath, $replaced->currentFile()->path);
        $this->assertSame(1, VideoFile::query()->where('video_id', $replaced->id)->where('is_current', true)->count());
        Storage::disk('local')->assertMissing($originalPath);
        Storage::disk('local')->assertExists($replaced->currentFile()->path);

        Livewire::actingAs($admin)->test(Videos::class)
            ->set('courseId', $course->id)
            ->set('moduleId', $module->id)
            ->call('edit', $videos[0]->id)
            ->set('is_published', false)
            ->call('save')
            ->assertHasNoErrors();
        $this->get(route('education.courses.show', ['course' => $course->fresh()->slug]))
            ->assertOk()
            ->assertDontSee('آشنایی رایگان');
        Livewire::actingAs($admin)->test(Videos::class)
            ->set('courseId', $course->id)
            ->set('moduleId', $module->id)
            ->call('edit', $videos[0]->id)
            ->set('is_published', true)
            ->call('save')
            ->assertHasNoErrors();
    }

    public function test_thirteen_megabyte_video_is_stored_on_the_private_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $admin = $this->admin();
        $course = $this->saveCourse($admin, 'دوره حجم فایل', Course::SOURCE_MANUAL, true);
        $module = $this->pricedModule($admin, $course, 'ماژول حجم', 100);

        Livewire::actingAs($admin)->test(Videos::class)
            ->set('courseId', $course->id)
            ->set('moduleId', $module->id)
            ->call('openCreate')
            ->set('title', 'ویدیوی سیزده مگابایت')
            ->set('is_published', true)
            ->set('file', $this->mp4('large.mp4', 13 * 1024 * 1024))
            ->call('save')
            ->assertHasNoErrors();

        $video = Video::query()->where('title', 'ویدیوی سیزده مگابایت')->first();
        $this->assertNotNull($video?->currentFile());
        $this->assertStringStartsWith('education/private/', $video->currentFile()->path);
        Storage::disk('local')->assertExists($video->currentFile()->path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_public_page_purchase_and_stream_controls(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $course = $this->saveCourse($admin, 'دوره عمومی ممیزی', Course::SOURCE_MANUAL, true);
        $module = $this->pricedModule($admin, $course, 'ماژول بازشونده', 275);
        $other = $this->pricedModule($admin, $course, 'ماژول قفل', 410);
        $free = $this->video($admin, $course, $module, 'معرفی رایگان', true);
        $paid = $this->video($admin, $course, $module, 'آموزش پولی', false);
        $foreign = $this->video($admin, $course, $other, 'آموزش ماژول دیگر', false);

        $guest = $this->get(route('education.courses.show', ['course' => $course->slug]));
        $guest->assertOk()
            ->assertSee('275 تومان')
            ->assertSee('410 تومان')
            ->assertSee('قفل است')
            ->assertSee('پخش رایگان')
            ->assertSee('edu-drop is-locked', false)
            ->assertDontSee(route('education.videos.watch', ['video' => $paid->slug]))
            ->assertDontSee('education/private');

        $media = URL::temporarySignedRoute('education.media', now()->addMinutes(5), ['video' => $free->id]);
        $this->assertStringNotContainsString('education/private', $media);
        $played = $this->get($media);
        $played->assertOk();
        $this->assertStringNotContainsString('education/private', (string) $played->headers->get('content-disposition'));
        $this->get(route('education.videos.watch', ['video' => $free->slug]))->assertOk()->assertDontSee('education/private');

        $user = User::factory()->create(['phone' => '09120000991']);
        $quoted = app(EducationCheckoutService::class)->placeOrder($user, 'module', $module->id);
        $this->assertSame('275.00', number_format((float) $quoted->total_amount, 2, '.', ''));
        $this->assertSame('module', $quoted->snapshot['target_type']);
        $this->assertSame($module->id, (int) $quoted->snapshot['target_id']);
        $this->assertSame(0, Entitlement::query()->count());
        $this->assertNotSame(Order::PAYMENT_PAID, $quoted->payment_status);

        $quoted->update([
            'status' => Order::STATUS_PAID,
            'payment_status' => Order::PAYMENT_PAID,
            'paid_amount' => $quoted->total_amount,
            'paid_at' => now(),
        ]);
        app(EducationFulfillmentService::class)->syncOrder($quoted->fresh());
        $this->assertSame(1, Entitlement::query()->where('source_order_id', $quoted->id)->whereNull('revoked_at')->count());

        $this->actingAs($user)
            ->get(route('education.courses.show', ['course' => $course->slug, 'open' => $module->id]))
            ->assertOk()
            ->assertSee('دسترسی فعال')
            ->assertSee('مشاهده آموزش‌ها')
            ->assertSee('<details', false)
            ->assertSee($paid->title)
            ->assertSee($free->title)
            ->assertDontSee(route('education.videos.watch', ['video' => $foreign->slug]))
            ->assertDontSee('>دانلود<', false);

        $this->actingAs($user)->get(route('education.account'))
            ->assertOk()
            ->assertSee($module->title)
            ->assertSee($paid->title)
            ->assertDontSee($other->title);

        $this->actingAs($user)
            ->get(route('education.videos.watch', ['video' => $paid->slug]))
            ->assertOk()
            ->assertDontSee('دانلود')
            ->assertDontSee('education/private');

        $paidMedia = URL::temporarySignedRoute('education.media', now()->addMinutes(5), ['video' => $paid->id]);
        $this->actingAs($user)->get($paidMedia)->assertOk();
        $download = URL::temporarySignedRoute('education.download', now()->addMinutes(5), ['video' => $paid->id]);
        $this->actingAs($user)->get($download)->assertForbidden();
        auth()->logout();
        $this->get($paidMedia)->assertForbidden();
        $this->get(route('education.media', ['video' => $paid->id]))->assertForbidden();
        $expired = URL::temporarySignedRoute('education.media', now()->subMinute(), ['video' => $paid->id]);
        $this->actingAs($user)->get($expired)->assertForbidden();
        $tampered = preg_replace('/signature=[^&]+/', 'signature=tampered', $paidMedia);
        $this->actingAs($user)->get($tampered)->assertForbidden();
        $stranger = User::factory()->create(['phone' => '09120000992']);
        $this->actingAs($stranger)->get($paidMedia)->assertForbidden();
        $direct = $this->get('/storage/'.$paid->currentFile()->path);
        $direct->assertForbidden();
        $this->assertStringNotContainsString('ftyp', $direct->getContent());
    }

    private function saveCourse(User $admin, string $title, string $source, bool $published = false): Course
    {
        Livewire::actingAs($admin)->test(Courses::class)
            ->call('openCreate')
            ->set('title', $title)
            ->set('module_source', $source)
            ->set('is_published', $published)
            ->call('save')
            ->assertHasNoErrors();

        return Course::query()->where('title', $title)->firstOrFail();
    }

    private function pricedModule(User $admin, Course $course, string $title, int $price): Module
    {
        Livewire::actingAs($admin)->test(Modules::class)
            ->set('courseId', $course->id)
            ->call('openCreate')
            ->set('title', $title)
            ->set('price', $price)
            ->set('price_on_request', false)
            ->set('sale_enabled', true)
            ->set('is_published', true)
            ->call('save')
            ->assertHasNoErrors();

        return Module::query()->where('title', $title)->firstOrFail();
    }

    private function video(User $admin, Course $course, Module $module, string $title, bool $free): Video
    {
        Livewire::actingAs($admin)->test(Videos::class)
            ->set('courseId', $course->id)
            ->set('moduleId', $module->id)
            ->call('openCreate')
            ->set('title', $title)
            ->set('is_free', $free)
            ->set('is_published', true)
            ->set('file', $this->mp4($title.'.mp4'))
            ->call('save')
            ->assertHasNoErrors();

        return Video::query()->where('title', $title)->firstOrFail();
    }

    private function pricingModule(string $name): PricingModule
    {
        $product = Product::query()->create([
            'type' => Product::TYPE_SOFTWARE,
            'calculator_type' => Product::CALCULATOR_MODULE,
            'name' => 'سپیدار ممیزی',
            'slug' => 'audit-sepidar-'.strtolower(\Illuminate\Support\Str::random(4)),
            'base_price' => 0,
            'is_active' => true,
        ]);
        $plan = PricingPlan::query()->create([
            'product_id' => $product->id,
            'name' => 'طرح ممیزی',
            'slug' => 'audit-plan-'.strtolower(\Illuminate\Support\Str::random(4)),
            'base_price' => 0,
            'is_active' => true,
        ]);

        return PricingModule::query()->create([
            'pricing_plan_id' => $plan->id,
            'name' => $name,
            'category' => 'system',
            'price' => 10,
            'is_active' => true,
        ]);
    }

    private function dashtProduct(string $name): Product
    {
        return Product::query()->create([
            'type' => Product::TYPE_SOFTWARE,
            'calculator_type' => Product::CALCULATOR_DASHT,
            'name' => $name,
            'slug' => 'audit-dasht-'.strtolower(\Illuminate\Support\Str::random(4)),
            'base_price' => 0,
            'is_active' => true,
        ]);
    }

    private function mp4(string $name, int $padBytes = 0): File
    {
        $bytes = hex2bin('00000018667479706d703432000000006d70343269736f6d');
        if ($padBytes > 0) {
            $bytes .= str_repeat("\0", $padBytes);
        }

        return File::createWithContent($name, $bytes);
    }

    private function admin(): User
    {
        $role = Role::query()->create(['role_name' => 'مدیر ممیزی', 'role_type' => 'admin']);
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

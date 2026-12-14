<?php

namespace Packages\Education\Tests\Feature;

use App\Models\AdminSection;
use App\Models\AdminSubsection;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Packages\Catalog\Models\Product;
use Packages\Education\Http\Livewire\Admin\Modules;
use Packages\Education\Http\Livewire\Admin\Videos;
use Packages\Education\Models\Chapter;
use Packages\Education\Models\Course;
use Packages\Education\Models\Entitlement;
use Packages\Education\Models\Module;
use Packages\Education\Models\SoftwareMapping;
use Packages\Education\Models\Video;
use Packages\Education\Services\EducationAccessService;
use Packages\Education\Services\EducationCheckoutService;
use Packages\Education\Services\EducationContentService;
use Packages\Education\Services\EducationFulfillmentService;
use Packages\Education\Services\Video\VideoProviderManager;
use Packages\Education\Services\VideoProgressService;
use Packages\Education\Support\EducationSource;
use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingPlan;
use Packages\Sales\Models\Order;
use Tests\TestCase;

class EducationHierarchyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_define_four_course_types_and_matching_modules(): void
    {
        $content = app(EducationContentService::class);
        $sepidar = $this->course($content, 'سپیدار', Course::SOURCE_SEPIDAR);
        $dasht = $this->course($content, 'دشت', Course::SOURCE_DASHT);
        $cloud = $this->course($content, 'سپیدار ابری', Course::SOURCE_MANUAL);
        $rahkaran = $this->course($content, 'راهکاران', Course::SOURCE_MANUAL);

        $this->assertSame(
            [Course::SOURCE_SEPIDAR, Course::SOURCE_DASHT, Course::SOURCE_MANUAL, Course::SOURCE_MANUAL],
            [$sepidar->module_source, $dasht->module_source, $cloud->module_source, $rahkaran->module_source]
        );

        [$accounting, $warehouse] = $this->pricingPair('حسابداری');
        $decoy = $content->saveModule([
            'course_id' => $sepidar->id,
            'title' => 'حسابداری',
            'is_published' => false,
        ]);
        $linked = $content->adoptPricingModule($sepidar->fresh(), $accounting->id);
        $again = $content->adoptPricingModule($sepidar->fresh(), $accounting->id);
        $this->assertSame($linked->id, $again->id);
        $this->assertNotSame($decoy->id, $linked->id);
        $this->assertSame($accounting->id, (int) $linked->softwareMappings()->value('pricing_module_id'));
        $this->assertSame(1, SoftwareMapping::query()->where('pricing_module_id', $accounting->id)->count());

        try {
            $content->adoptPricingModule($cloud->fresh(), $accounting->id);
            $this->fail('ماژول سپیدار نباید به دوره دستی وصل شود.');
        } catch (ValidationException) {
            $this->assertSame(1, SoftwareMapping::query()->where('pricing_module_id', $accounting->id)->count());
        }

        $second = $content->adoptPricingModule($sepidar->fresh(), $warehouse->id);
        $this->assertNotSame($linked->id, $second->id);

        $parts = $this->dashtProduct('دشت لوازم یدکی');
        $market = $this->dashtProduct('دشت سوپرمارکت');
        $partsModule = $content->adoptDashtProduct($dasht->fresh(), $parts->id);
        $marketModule = $content->adoptDashtProduct($dasht->fresh(), $market->id);
        $this->assertNotSame($partsModule->id, $marketModule->id);
        $this->assertSame($parts->id, (int) $partsModule->catalog_product_id);
        $this->assertSame($partsModule->id, $content->adoptDashtProduct($dasht->fresh(), $parts->id)->id);

        $custom = $content->saveModule([
            'course_id' => $dasht->id,
            'title' => 'دشت قنادی',
            'description' => 'نسخه قابل مدیریت در پنل',
            'price' => 180,
            'sale_enabled' => true,
            'price_on_request' => false,
            'is_published' => true,
        ]);
        $this->assertNull($custom->catalog_product_id);

        $sales = $content->saveModule([
            'course_id' => $cloud->id,
            'title' => 'ماژول فروش',
            'price' => 90,
            'sale_enabled' => true,
            'price_on_request' => false,
            'is_published' => true,
        ]);
        $finance = $content->saveModule([
            'course_id' => $rahkaran->id,
            'title' => 'ماژول مالی',
            'price' => 70,
            'sale_enabled' => true,
            'price_on_request' => false,
            'is_published' => true,
        ]);
        $this->assertNotSame($sales->course_id, $finance->course_id);
        $this->assertSame('90.00', number_format((float) $sales->price, 2, '.', ''));
        $this->assertSame('70.00', number_format((float) $finance->price, 2, '.', ''));
    }

    public function test_module_videos_follow_that_module_grant_and_free_intro_stays_open(): void
    {
        $content = app(EducationContentService::class);
        $course = $this->course($content, 'سپیدار', Course::SOURCE_SEPIDAR, true);
        [$accounting] = $this->pricingPair('حسابداری');
        $module = $content->adoptPricingModule($course, $accounting->id);
        $content->saveModule([
            'course_id' => $course->id,
            'title' => $module->title,
            'price' => 250,
            'sale_enabled' => true,
            'price_on_request' => false,
            'is_published' => true,
        ], $module);
        $other = $content->saveModule([
            'course_id' => $course->id,
            'title' => 'فروش',
            'price' => 400,
            'sale_enabled' => true,
            'price_on_request' => false,
            'is_published' => true,
        ]);

        $intro = $this->publish($content->placeVideo($module, [
            'title' => 'آشنایی با محیط',
            'is_free' => true,
            'allow_download' => true,
            'is_published' => false,
            'sort_order' => 1,
        ]));
        $second = $content->placeVideo($module, [
            'title' => 'ثبت سند',
            'is_free' => false,
            'allow_download' => true,
            'is_published' => false,
            'duration_seconds' => 100,
            'sort_order' => 2,
        ]);
        $this->publish($second);
        $foreign = $this->publish($content->placeVideo($other, [
            'title' => 'فاکتور فروش',
            'is_published' => false,
            'sort_order' => 1,
        ]));

        $this->assertFalse((bool) $second->allow_download);
        $this->assertSame((int) $module->id, (int) $intro->chapter->module_id);
        $this->assertSame((int) $intro->chapter_id, (int) $second->chapter_id);
        $this->assertNotSame((int) $intro->chapter_id, (int) $foreign->chapter_id);
        $this->assertSame(Chapter::MODULE_VIDEOS, $intro->chapter->description);

        try {
            $content->placeVideo($other, ['title' => 'جابه‌جایی اشتباه', 'is_published' => false], $second);
            $this->fail('ویدیو نباید به ماژول دیگر منتقل شود.');
        } catch (ValidationException) {
            $this->assertSame((int) $module->id, (int) $second->fresh()->chapter->module_id);
        }

        $access = app(EducationAccessService::class);
        $this->assertTrue($access->canStream(null, $intro));
        $this->assertFalse($access->canStream(null, $second));

        $this->storePrivateFile($intro);
        $this->get(route('education.courses.show', ['course' => $course->slug]))
            ->assertOk()
            ->assertSee('پخش رایگان')
            ->assertSee('250 تومان')
            ->assertSee('400 تومان')
            ->assertDontSee('دانلود')
            ->assertDontSee(route('education.videos.watch', ['video' => $second->slug]));
        $this->get(URL::temporarySignedRoute('education.media', now()->addMinutes(5), ['video' => $intro->id]))
            ->assertOk();

        $user = User::factory()->create(['phone' => '09125550001']);
        $order = app(EducationCheckoutService::class)->placeOrder($user, 'module', $module->id);
        $this->assertSame('250.00', number_format((float) $order->total_amount, 2, '.', ''));
        $this->markPaid($order);
        app(EducationFulfillmentService::class)->syncOrder($order->fresh());

        $this->assertTrue($access->canStream($user, $intro));
        $this->assertTrue($access->canStream($user, $second));
        $this->assertFalse($access->canAccessModule($user, $other));
        $this->assertFalse($access->canStream($user, $foreign));

        $later = $this->publish($content->placeVideo($module->fresh(), [
            'title' => 'گزارش‌گیری',
            'is_published' => false,
            'sort_order' => 3,
        ]));
        $this->assertTrue($access->canStream($user, $later));

        app(VideoProgressService::class)->save($user, $second, 30);
        $this->actingAs($user)->get(route('education.account'))
            ->assertOk()
            ->assertSee($module->title)
            ->assertSee('ثبت سند')
            ->assertSee('گزارش‌گیری')
            ->assertDontSee('فاکتور فروش')
            ->assertSee('30٪');

        $this->actingAs($user)
            ->get(route('education.videos.watch', ['video' => $second->slug]))
            ->assertOk()
            ->assertDontSee('دانلود');

        $otherOrder = app(EducationCheckoutService::class)->placeOrder($user, 'module', $other->id);
        $this->markPaid($otherOrder);
        app(EducationFulfillmentService::class)->syncOrder($otherOrder->fresh());
        $access->revokeOrder($otherOrder->fresh(), 'بازگشت وجه');
        $this->assertTrue($access->canStream($user, $second));
        $this->assertFalse($access->canStream($user, $foreign));
        $this->assertSame(1, Entitlement::query()->where('source_order_id', $order->id)->whereNull('revoked_at')->count());
    }

    public function test_admin_forms_follow_the_selected_course_and_keep_playback_progressive(): void
    {
        $content = app(EducationContentService::class);
        $sepidar = $this->course($content, 'سپیدار', Course::SOURCE_SEPIDAR);
        $manual = $this->course($content, 'راهکاران', Course::SOURCE_MANUAL);
        $module = $content->saveModule(['course_id' => $sepidar->id, 'title' => 'حسابداری', 'is_published' => true]);
        $other = $content->saveModule(['course_id' => $manual->id, 'title' => 'ماژول مالی', 'is_published' => true]);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.education.modules'))->assertOk()->assertSee('ماژول‌ها');
        $this->actingAs($admin)->get(route('admin.education.videos'))->assertOk()->assertSee('ویدیوها');

        Livewire::actingAs($admin)->test(Modules::class)
            ->set('courseId', $sepidar->id)
            ->assertSee('انتخاب فقط با شناسه')
            ->assertDontSee('عنوان ماژول را خودتان بنویسید')
            ->set('courseId', $manual->id)
            ->assertSee('عنوان ماژول را خودتان بنویسید')
            ->assertDontSee('انتخاب فقط با شناسه');

        Livewire::actingAs($admin)->test(Videos::class)
            ->set('courseId', $sepidar->id)
            ->set('moduleId', $module->id)
            ->call('openCreate')
            ->set('title', 'تعریف کدینگ')
            ->set('is_published', false)
            ->call('save')
            ->assertHasNoErrors()
            ->call('openCreate')
            ->set('title', 'گزارش‌ها')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('تعریف کدینگ')
            ->assertSee('گزارش‌ها')
            ->set('courseId', $manual->id)
            ->assertSet('moduleId', '')
            ->set('moduleId', $other->id)
            ->assertDontSee('تعریف کدینگ');

        $this->assertSame(2, Video::query()->whereHas('chapter', fn ($query) => $query->where('module_id', $module->id))->count());
        $this->assertSame(0, Video::query()->whereHas('chapter', fn ($query) => $query->where('module_id', $other->id))->count());

        config(['education.video.stream_driver' => 'hls', 'education.video.hls_enabled' => false]);
        $this->assertSame('progressive', app(VideoProviderManager::class)->streamDriver());
        $this->assertFalse(config('education.video.hls_enabled'));
    }

    public function test_existing_module_entitlement_survives_the_new_video_bucket(): void
    {
        $content = app(EducationContentService::class);
        $course = $this->course($content, 'دشت', Course::SOURCE_DASHT, true);
        $module = $content->saveModule([
            'course_id' => $course->id,
            'title' => 'دشت پوشاک',
            'price' => 100,
            'sale_enabled' => true,
            'price_on_request' => false,
            'is_published' => true,
        ]);
        $chapter = $content->saveChapter([
            'module_id' => $module->id,
            'title' => 'ثبت اسناد',
            'is_published' => true,
        ]);
        $legacy = $this->publish($content->saveVideo([
            'chapter_id' => $chapter->id,
            'title' => 'ویدیوی قبلی',
            'is_published' => false,
            'provider' => 'local',
        ]));
        $user = User::factory()->create(['phone' => '09125550002']);
        app(EducationAccessService::class)->grant(
            $user,
            'module',
            $module->id,
            EducationSource::SOFTWARE_PURCHASE,
            null,
            true,
            false
        );
        $added = $this->publish($content->placeVideo($module, ['title' => 'ویدیوی تازه', 'is_published' => false]));

        $access = app(EducationAccessService::class);
        $this->assertTrue($access->canStream($user, $legacy));
        $this->assertTrue($access->canStream($user, $added));
        $this->assertSame(1, Entitlement::query()->count());
    }

    private function publish(Video $video): Video
    {
        $video->update(['is_published' => true]);

        return $video->fresh('chapter.module.course');
    }

    private function course(EducationContentService $content, string $title, string $source, bool $published = false): Course
    {
        return $content->saveCourse([
            'title' => $title,
            'module_source' => $source,
            'description' => 'توضیح '.$title,
            'is_published' => $published,
            'sale_enabled' => false,
            'price' => 0,
        ]);
    }

    /**
     * @return list<PricingModule>
     */
    private function pricingPair(string $name): array
    {
        $product = Product::query()->create([
            'type' => Product::TYPE_SOFTWARE,
            'calculator_type' => Product::CALCULATOR_MODULE,
            'name' => 'سپیدار تست',
            'slug' => 'sepidar-'.strtolower(\Illuminate\Support\Str::random(5)),
            'base_price' => 0,
            'is_active' => true,
        ]);
        $plan = PricingPlan::query()->create([
            'product_id' => $product->id,
            'name' => 'طرح',
            'slug' => 'plan-'.strtolower(\Illuminate\Support\Str::random(5)),
            'base_price' => 0,
            'is_active' => true,
        ]);
        $make = fn (string $moduleName) => PricingModule::query()->create([
            'pricing_plan_id' => $plan->id,
            'name' => $moduleName,
            'category' => 'system',
            'price' => 10,
            'is_active' => true,
        ]);

        return [$make($name), $make($name)];
    }

    private function dashtProduct(string $name): Product
    {
        return Product::query()->create([
            'type' => Product::TYPE_SOFTWARE,
            'calculator_type' => Product::CALCULATOR_DASHT,
            'name' => $name,
            'slug' => 'dasht-'.strtolower(\Illuminate\Support\Str::random(5)),
            'base_price' => 0,
            'is_active' => true,
        ]);
    }

    private function markPaid(Order $order): void
    {
        $order->update([
            'status' => Order::STATUS_PAID,
            'payment_status' => Order::PAYMENT_PAID,
            'paid_amount' => $order->total_amount,
            'paid_at' => now(),
        ]);
    }

    private function storePrivateFile(Video $video): void
    {
        Storage::fake('local');
        $path = 'education/private/'.$video->slug.'.mp4';
        Storage::disk('local')->put($path, 'fake-video');
        $video->files()->create([
            'disk' => 'local',
            'path' => $path,
            'original_name' => $video->slug.'.mp4',
            'mime' => 'video/mp4',
            'size_bytes' => 10,
            'status' => 'ready',
            'is_current' => true,
        ]);
    }

    private function admin(): User
    {
        $role = Role::query()->create(['role_name' => 'مدیر آموزش', 'role_type' => 'admin']);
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

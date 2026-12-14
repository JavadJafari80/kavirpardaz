<?php

namespace Packages\Education\Tests\Feature;

use App\Models\AdminSection;
use App\Models\AdminSubsection;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Packages\Catalog\Models\Product;
use Packages\Customers\Models\Customer;
use Packages\Education\Database\Seeders\EducationSeeder;
use Packages\Education\EducationServiceProvider;
use Packages\Education\Models\Category;
use Packages\Education\Models\Chapter;
use Packages\Education\Models\Course;
use Packages\Education\Models\Entitlement;
use Packages\Education\Models\Module;
use Packages\Education\Models\SoftwareMapping;
use Packages\Education\Models\Video;
use Packages\Education\Models\VideoFile;
use Packages\Education\Services\EducationAccessService;
use Packages\Education\Services\EducationCheckoutService;
use Packages\Education\Services\EducationFulfillmentService;
use Packages\Education\Services\EducationLibraryService;
use Packages\Education\Services\Video\VideoProviderManager;
use Packages\Education\Services\VideoProgressService;
use Packages\Education\Support\EducationSource;
use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingPlan;
use Packages\Sales\Models\Order;
use Tests\TestCase;

class EducationPlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_module_is_registered_and_public_catalog_renders(): void
    {
        $this->assertTrue(app()->getProvider(EducationServiceProvider::class) !== null);
        $this->assertTrue(config('education.enabled'));
        $this->assertSame('Education', config('education.name'));

        $this->get(route('education.index'))
            ->assertOk()
            ->assertSee('آموزش');
    }

    public function test_paid_video_is_hidden_from_playback_without_purchase(): void
    {
        [$video] = $this->tree();
        $user = User::factory()->create(['phone' => '09120000001']);
        $this->storePrivateFile($video);

        $this->actingAs($user);
        $url = URL::temporarySignedRoute('education.media', now()->addMinutes(5), ['video' => $video->id]);

        $this->get($url)->assertForbidden();
        $this->assertFalse(app(EducationAccessService::class)->canStream($user, $video->fresh()));
        $this->get(route('education.videos.show', ['video' => $video->slug]))
            ->assertOk()
            ->assertDontSee('education/private');
    }

    public function test_video_purchase_opens_only_that_video(): void
    {
        [$video, $other, $chapter, $module, $course] = $this->tree();
        $user = User::factory()->create(['phone' => '09120000002']);
        $order = $this->buy($user, 'video', $video->id);
        $this->markPaid($order);

        $access = app(EducationAccessService::class);
        $this->assertTrue($access->canStream($user, $video->fresh('chapter.module.course')));
        $this->assertFalse($access->canStream($user, $other->fresh('chapter.module.course')));
        $this->assertFalse($access->canAccessChapter($user, $chapter->fresh('module')));
        $this->assertFalse($access->canAccessModule($user, $module->fresh()));
        $this->assertSame(1, Entitlement::query()->count());

        $this->actingAs($user)
            ->get(route('education.videos.watch', ['video' => $video->slug]))
            ->assertOk()
            ->assertSee($video->title)
            ->assertDontSee('education/private');
        $this->actingAs($user)
            ->get(route('education.account'))
            ->assertOk()
            ->assertSee('خرید مستقیم ویدئو');
        $this->get(route('education.courses.show', ['course' => $course->slug]))
            ->assertOk()
            ->assertSee($course->title);
    }

    public function test_chapter_module_and_course_purchases_cover_their_scope(): void
    {
        [$video, $other, $chapter, $module, $course, $outside] = $this->tree();
        $access = app(EducationAccessService::class);

        $chapterUser = User::factory()->create(['phone' => '09120000003']);
        $this->markPaid($this->buy($chapterUser, 'chapter', $chapter->id));
        $this->assertTrue($access->canStream($chapterUser, $video->fresh('chapter.module.course')));
        $this->assertTrue($access->canStream($chapterUser, $other->fresh('chapter.module.course')));
        $this->assertFalse($access->canStream($chapterUser, $outside->fresh('chapter.module.course')));

        $moduleUser = User::factory()->create(['phone' => '09120000004']);
        $this->markPaid($this->buy($moduleUser, 'module', $module->id));
        $this->assertTrue($access->canAccessModule($moduleUser, $module->fresh()));
        $this->assertTrue($access->canStream($moduleUser, $outside->fresh('chapter.module.course')) === false);
        $this->assertTrue($access->canStream($moduleUser, $video->fresh('chapter.module.course')));

        $courseUser = User::factory()->create(['phone' => '09120000005']);
        $this->markPaid($this->buy($courseUser, 'course', $course->id));
        $this->assertTrue($access->canAccessCourse($courseUser, $course->fresh()));
        $this->assertTrue($access->canStream($courseUser, $outside->fresh('chapter.module.course')));
    }

    public function test_software_purchase_grants_only_mapped_modules_and_does_not_use_names(): void
    {
        [, , , $accounting, , $warehouseVideo, $warehouse] = $this->tree(withSecondModule: true);
        [$accountingSoftware, $warehouseSoftware, $decoy] = $this->pricingModules();
        SoftwareMapping::query()->create(['module_id' => $accounting->id, 'pricing_module_id' => $accountingSoftware->id]);
        SoftwareMapping::query()->create(['module_id' => $warehouse->id, 'pricing_module_id' => $warehouseSoftware->id]);

        $buyer = User::factory()->create(['phone' => '09121111111']);
        $admin = User::factory()->create(['phone' => '09129999999']);
        $customer = Customer::query()->create(['full_name' => 'خریدار', 'mobile' => '09121111111']);

        $order = $this->softwareOrder($customer, $admin, [$accountingSoftware->id], [
            ['id' => $decoy->id, 'type' => 'module', 'name' => $warehouseSoftware->name],
        ]);
        $this->markPaid($order);

        $access = app(EducationAccessService::class);
        $this->assertTrue($access->canAccessModule($buyer, $accounting->fresh()));
        $this->assertFalse($access->canAccessModule($buyer, $warehouse->fresh()));
        $this->assertFalse($access->canStream($buyer, $warehouseVideo->fresh('chapter.module.course')));
        $this->assertSame(0, Entitlement::query()->where('user_id', $admin->id)->count());
    }

    public function test_paid_software_modules_open_only_the_mapped_education_even_when_the_link_is_added_later(): void
    {
        [, , , $accounting, $course, , $warehouse] = $this->tree(withSecondModule: true);
        $accounting->update(['is_published' => false, 'title' => 'سیستم حسابداری آزمایشی']);
        [$accountingSoftware, $warehouseSoftware] = $this->pricingModules();

        $buyer = User::factory()->create(['phone' => '09125555555']);
        $customer = Customer::query()->create(['full_name' => 'خریدار', 'mobile' => '09125555555']);
        $order = $this->softwareOrder($customer, $buyer, [$accountingSoftware->id, $warehouseSoftware->id]);
        $this->markPaid($order);
        $this->assertSame(0, Entitlement::query()->where('user_id', $buyer->id)->count());

        SoftwareMapping::query()->create([
            'module_id' => $accounting->id,
            'pricing_module_id' => $accountingSoftware->id,
        ]);

        $access = app(EducationAccessService::class);
        $this->assertTrue($access->canAccessModule($buyer, $accounting->fresh()));
        $this->assertFalse($access->canAccessModule($buyer, $warehouse->fresh()));

        $modules = app(EducationLibraryService::class)->payload($buyer)['modules'];
        $this->assertTrue($modules->contains('id', $accounting->id));
        $this->assertFalse($modules->contains('id', $warehouse->id));

        $this->actingAs($buyer)->get(route('education.account'))
            ->assertOk()
            ->assertSee($accounting->title)
            ->assertSee('دسترسی فعال')
            ->assertSee('acc-card')
            ->assertDontSee($warehouse->title);
        foreach (['education.account.courses', 'education.account.videos', 'education.account.progress'] as $name) {
            $this->actingAs($buyer)->get(route($name))->assertOk()->assertSee('acc-page-title');
        }
        $this->actingAs($buyer)
            ->get(route('education.courses.show', ['course' => $course->slug]))
            ->assertOk()
            ->assertSee($accounting->title)
            ->assertSee('دسترسی فعال');

        auth()->logout();
        $this->get(route('education.courses.show', ['course' => $course->slug]))
            ->assertOk()
            ->assertDontSee($accounting->title);

        $access->revokeOrder($order->fresh(), 'بازگشت وجه');
        $order->update(['status' => Order::STATUS_REFUNDED, 'payment_status' => Order::PAYMENT_REFUNDED]);
        $this->assertFalse($access->canAccessModule($buyer, $accounting->fresh()));

        $refundedBuyer = User::factory()->create(['phone' => '09126666666']);
        $refundedCustomer = Customer::query()->create(['full_name' => 'برگشت', 'mobile' => '09126666666']);
        $refunded = $this->softwareOrder($refundedCustomer, $refundedBuyer, [$accountingSoftware->id]);
        $refunded->update(['status' => Order::STATUS_REFUNDED, 'payment_status' => Order::PAYMENT_REFUNDED]);
        $this->assertFalse($access->canAccessModule($refundedBuyer, $accounting->fresh()));
        $this->assertSame(0, Entitlement::query()->where('user_id', $refundedBuyer->id)->count());
    }

    public function test_independent_purchase_survives_software_refund_and_upgrade_adds_access(): void
    {
        [, , , $accounting, , $warehouseVideo, $warehouse] = $this->tree(withSecondModule: true);
        [$accountingSoftware, $warehouseSoftware] = $this->pricingModules();
        SoftwareMapping::query()->create(['module_id' => $accounting->id, 'pricing_module_id' => $accountingSoftware->id]);
        SoftwareMapping::query()->create(['module_id' => $warehouse->id, 'pricing_module_id' => $warehouseSoftware->id]);

        $buyer = User::factory()->create(['phone' => '09122222222']);
        $this->markPaid($this->buy($buyer, 'module', $warehouse->id));

        $customer = Customer::query()->create(['full_name' => 'خریدار', 'mobile' => '09122222222']);
        $first = $this->softwareOrder($customer, $buyer, [$accountingSoftware->id]);
        $this->markPaid($first);
        $upgrade = $this->softwareOrder($customer, $buyer, [$warehouseSoftware->id]);
        $this->markPaid($upgrade);

        $access = app(EducationAccessService::class);
        $this->assertTrue($access->canAccessModule($buyer, $accounting->fresh()));
        $this->assertTrue($access->canAccessModule($buyer, $warehouse->fresh()));

        $upgrade->update(['status' => Order::STATUS_REFUNDED, 'payment_status' => Order::PAYMENT_REFUNDED]);

        $this->assertTrue($access->canAccessModule($buyer, $warehouse->fresh()));
        $this->assertTrue($access->canAccessModule($buyer, $accounting->fresh()));
        $this->assertTrue($access->canStream($buyer, $warehouseVideo->fresh('chapter.module.course')));
    }

    public function test_expired_or_revoked_grant_does_not_open_video_and_admin_grant_is_personal(): void
    {
        [$video] = $this->tree();
        $owner = User::factory()->create(['phone' => '09123333333']);
        $other = User::factory()->create(['phone' => '09124444444']);
        $access = app(EducationAccessService::class);

        $expired = $access->grant($owner, 'video', $video->id, EducationSource::ADMIN_GRANT, null, true, false, null, now()->subMinute(), null, 'منقضی');
        $this->assertFalse($access->canStream($owner, $video->fresh('chapter.module.course')));

        $expired->update(['ends_at' => now()->addDay(), 'revoked_at' => now(), 'revoke_reason' => 'لغو']);
        $this->assertFalse($access->canStream($owner, $video->fresh('chapter.module.course')));

        $access->grant($owner, 'video', $video->id, EducationSource::ADMIN_GRANT, null, true, true, null, now()->addDay(), $owner->id, 'فعال دوباره', [], true);
        $this->assertTrue($access->canStream($owner, $video->fresh('chapter.module.course')));
        $this->assertFalse($access->canStream($other, $video->fresh('chapter.module.course')));
    }

    public function test_price_is_calculated_on_the_server_and_failed_payment_grants_nothing(): void
    {
        [$video] = $this->tree();
        $video->update(['price' => 100, 'sale_price' => 80, 'sale_starts_at' => now()->subHour(), 'sale_ends_at' => now()->addHour()]);
        $user = User::factory()->create(['phone' => '09125555555']);

        $order = app(EducationCheckoutService::class)->placeOrder($user, 'video', $video->id);
        $this->assertSame('80.00', number_format((float) $order->total_amount, 2, '.', ''));
        $this->assertSame(0, Entitlement::query()->count());

        $again = app(EducationCheckoutService::class)->placeOrder($user, 'video', $video->id);
        $this->assertSame($order->id, $again->id);

        $this->markPaid($order);
        app(EducationFulfillmentService::class)->syncOrder($order->fresh());
        $this->assertSame(1, Entitlement::query()->where('source_order_id', $order->id)->count());
    }

    public function test_repeat_purchase_of_owned_content_is_rejected(): void
    {
        [$video] = $this->tree();
        $user = User::factory()->create(['phone' => '09126666666']);
        $this->markPaid($this->buy($user, 'video', $video->id));

        $this->expectException(ValidationException::class);
        app(EducationCheckoutService::class)->placeOrder($user, 'video', $video->id);
    }

    public function test_stream_and_download_are_independent_and_bad_uploads_are_rejected(): void
    {
        [$video] = $this->tree();
        $video->update(['allow_download' => true]);
        $this->storePrivateFile($video);
        $user = User::factory()->create(['phone' => '09127777777']);
        $access = app(EducationAccessService::class);
        $access->grant($user, 'video', $video->id, EducationSource::VIDEO_PURCHASE, 1, true, false, null, null, null, 'پخش');

        $this->actingAs($user);
        $stream = URL::temporarySignedRoute('education.media', now()->addMinutes(5), ['video' => $video->id]);
        $download = URL::temporarySignedRoute('education.download', now()->addMinutes(5), ['video' => $video->id]);
        $this->get($stream)->assertOk();
        $this->get($download)->assertForbidden();

        $expired = URL::temporarySignedRoute('education.media', now()->subMinute(), ['video' => $video->id]);
        $this->get($expired)->assertForbidden();

        $this->expectException(ValidationException::class);
        app(VideoProviderManager::class)->storeLocal($video, UploadedFile::fake()->create('evil.php', 20, 'application/x-php'));
    }

    public function test_invalid_provider_is_rejected_and_progress_is_saved(): void
    {
        [$video] = $this->tree();
        $user = User::factory()->create(['phone' => '09128888888']);
        app(EducationAccessService::class)->grant($user, 'video', $video->id, EducationSource::VIDEO_PURCHASE, 2, true, false, null, null, null, 'پخش');
        $video->update(['duration_seconds' => 100]);

        app(VideoProgressService::class)->save($user, $video->fresh(), 40);
        $this->assertDatabaseHas('edu_video_progress', ['user_id' => $user->id, 'video_id' => $video->id, 'position_seconds' => 40]);

        $this->expectException(\Packages\Education\Exceptions\InvalidVideoProviderException::class);
        app(VideoProviderManager::class)->assertProvider('ftp');
    }

    public function test_free_video_streams_for_guests_and_disabling_module_keeps_data(): void
    {
        [$video] = $this->tree();
        $video->update(['is_free' => true, 'price' => 0]);
        $this->storePrivateFile($video);
        $url = URL::temporarySignedRoute('education.media', now()->addMinutes(5), ['video' => $video->id]);
        $this->get($url)->assertOk();

        config(['education.enabled' => false]);
        $this->get('/education')->assertNotFound();
        $this->assertDatabaseHas('edu_videos', ['id' => $video->id]);
        $this->get('/login')->assertOk();
    }

    public function test_migration_rolls_back_and_seeder_is_idempotent(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('edu_courses'));
        $migration = require base_path('packages/Education/database/migrations/2026_12_12_120000_create_education_tables.php');
        $migration->down();
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('edu_courses'));
        $migration->up();
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('edu_entitlements'));

        $seeder = new EducationSeeder();
        $seeder->run();
        $count = Category::query()->count();
        Category::query()->where('slug', 'sepidar')->update(['name' => 'نام مدیر']);
        $seeder->run();
        $this->assertSame($count, Category::query()->count());
        $this->assertSame('نام مدیر', Category::query()->where('slug', 'sepidar')->value('name'));
        $this->assertSame(0, Course::query()->count());
    }

    public function test_guest_cannot_open_admin_and_admin_page_renders(): void
    {
        $this->get('/admin/education')->assertRedirect();

        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/education')->assertOk()->assertSee('مدیریت آموزش');
    }

    /**
     * @return array{0: Video, 1: Video, 2: Chapter, 3: Module, 4: Course, 5?: Video, 6?: Module}
     */
    private function tree(bool $withSecondModule = false): array
    {
        $category = Category::query()->create(['name' => 'آموزش سپیدار', 'slug' => 'sepidar-test', 'is_active' => true]);
        $course = Course::query()->create([
            'category_id' => $category->id,
            'title' => 'دوره آزمایشی',
            'slug' => 'course-test',
            'level' => 'all',
            'price' => 500,
            'sale_enabled' => true,
            'is_published' => true,
        ]);
        $module = Module::query()->create([
            'course_id' => $course->id,
            'title' => 'حسابداری',
            'slug' => 'accounting',
            'price' => 200,
            'sale_enabled' => true,
            'is_published' => true,
        ]);
        $chapter = Chapter::query()->create([
            'module_id' => $module->id,
            'title' => 'ثبت اسناد',
            'price' => 90,
            'sale_enabled' => true,
            'is_published' => true,
        ]);
        $video = $this->video($chapter, 'ثبت سند', 'video-one', 30);
        $other = $this->video($chapter, 'سند دوم', 'video-two', 20);
        $outsideChapter = null;
        $warehouse = null;
        $warehouseVideo = null;
        if ($withSecondModule) {
            $warehouse = Module::query()->create([
                'course_id' => $course->id,
                'title' => 'انبار',
                'slug' => 'warehouse',
                'price' => 150,
                'sale_enabled' => true,
                'is_published' => true,
            ]);
            $outsideChapter = Chapter::query()->create([
                'module_id' => $warehouse->id,
                'title' => 'رسید انبار',
                'price' => 40,
                'sale_enabled' => true,
                'is_published' => true,
            ]);
            $warehouseVideo = $this->video($outsideChapter, 'رسید', 'video-warehouse', 15);
        } else {
            $otherModule = Module::query()->create([
                'course_id' => $course->id,
                'title' => 'فروش',
                'slug' => 'sales',
                'price' => 10,
                'sale_enabled' => true,
                'is_published' => true,
            ]);
            $outsideChapter = Chapter::query()->create([
                'module_id' => $otherModule->id,
                'title' => 'فاکتور',
                'price' => 10,
                'sale_enabled' => true,
                'is_published' => true,
            ]);
            $warehouseVideo = $this->video($outsideChapter, 'فاکتور فروش', 'video-outside', 10);
        }

        return [$video, $other, $chapter, $module, $course, $warehouseVideo, $warehouse];
    }

    private function video(Chapter $chapter, string $title, string $slug, int $price): Video
    {
        return Video::query()->create([
            'chapter_id' => $chapter->id,
            'title' => $title,
            'slug' => $slug,
            'provider' => 'local',
            'playback_type' => 'file',
            'price' => $price,
            'sale_enabled' => true,
            'is_published' => true,
            'allow_download' => false,
        ]);
    }

    private function buy(User $user, string $type, int $id): Order
    {
        return app(EducationCheckoutService::class)->placeOrder($user, $type, $id);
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
        $path = 'education/private/test-video.mp4';
        Storage::disk('local')->put($path, 'fake-video');
        VideoFile::query()->create([
            'video_id' => $video->id,
            'disk' => 'local',
            'path' => $path,
            'mime' => 'video/mp4',
            'size_bytes' => 10,
            'status' => 'ready',
            'is_current' => true,
        ]);
    }

    /**
     * @param  list<int>  $moduleIds
     * @param  list<array<string, mixed>>  $decoyRows
     */
    private function softwareOrder(Customer $customer, User $actor, array $moduleIds, array $decoyRows = []): Order
    {
        return Order::query()->create([
            'order_number' => 'O-EDU-'.strtoupper(\Illuminate\Support\Str::random(8)),
            'tracking_code' => strtoupper(\Illuminate\Support\Str::random(12)),
            'customer_id' => $customer->id,
            'user_id' => $actor->id,
            'source' => Order::SOURCE_QUOTE,
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => Order::PAYMENT_UNPAID,
            'fulfillment_status' => Order::FULFILLMENT_PENDING,
            'subtotal' => 1000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 1000,
            'paid_amount' => 0,
            'buyer_name' => $customer->full_name,
            'buyer_mobile' => $customer->mobile,
            'snapshot' => [
                'module_ids' => $moduleIds,
                'modules' => $decoyRows,
                'currency' => 'تومان',
            ],
        ]);
    }

    /**
     * @return list<PricingModule>
     */
    private function pricingModules(): array
    {
        $product = Product::query()->create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'سپیدار تست',
            'slug' => 'sepidar-edu-'.strtolower(\Illuminate\Support\Str::random(4)),
            'base_price' => 0,
            'is_active' => true,
        ]);
        $plan = PricingPlan::query()->create([
            'product_id' => $product->id,
            'name' => 'طرح تست',
            'slug' => 'plan-edu-'.strtolower(\Illuminate\Support\Str::random(4)),
            'base_price' => 0,
            'is_active' => true,
        ]);
        $make = fn (string $name) => PricingModule::query()->create([
            'pricing_plan_id' => $plan->id,
            'name' => $name,
            'category' => 'system',
            'price' => 10,
            'is_active' => true,
        ]);

        return [$make('حسابداری'), $make('انبار'), $make('انبار تقلبی')];
    }

    private function admin(): User
    {
        $role = Role::query()->create(['role_name' => 'مدیر آموزش', 'role_type' => 'admin']);
        $section = AdminSection::query()->create(['name' => 'آموزش‌ها', 'icon' => 'fas fa-graduation-cap']);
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

<?php

namespace Packages\Education\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Packages\Education\Models\Category;
use Packages\Education\Models\Chapter;
use Packages\Education\Models\Course;
use Packages\Education\Models\Entitlement;
use Packages\Education\Models\Module;
use Packages\Education\Models\Video;
use Packages\Education\Models\VideoFile;
use Packages\Education\Services\EducationAccessService;
use Packages\Education\Services\EducationCheckoutService;
use Packages\Education\Services\EducationFulfillmentService;
use Packages\Education\Support\EducationSource;
use Packages\Sales\Models\Order;
use Tests\TestCase;

class SepidarCourseSalesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_watch_the_intro_and_sees_every_published_module_locked(): void
    {
        [$course, $accounting, $warehouse, $intro, $paid] = $this->course();
        $this->storePrivateFile($intro);

        $response = $this->get(route('education.courses.show', ['course' => $course->slug]));

        $response->assertOk()
            ->assertSee('ویدیوی معرفی')
            ->assertSee('رایگان')
            ->assertSee('<video controls', false)
            ->assertSee($accounting->title)
            ->assertSee($warehouse->title)
            ->assertSee('200 تومان')
            ->assertSee('150 تومان')
            ->assertSee('قفل است')
            ->assertSee('ثبت اسناد')
            ->assertSee('خرید آموزش این ماژول')
            ->assertDontSee($intro->title)
            ->assertDontSee(route('education.videos.watch', ['video' => $paid->slug]));

        $media = URL::temporarySignedRoute('education.media', now()->addMinutes(5), ['video' => $intro->id]);
        $this->get($media)->assertOk();
    }

    public function test_module_purchase_uses_the_server_price_and_opens_only_that_module(): void
    {
        [$course, $accounting, $warehouse, , $paid, $otherVideo] = $this->course();
        $paid->update(['allow_download' => true]);
        $this->storePrivateFile($paid);
        $user = User::factory()->create(['phone' => '09120000001']);

        $order = app(EducationCheckoutService::class)->placeOrder($user, 'module', $accounting->id);
        $this->assertSame('200.00', number_format((float) $order->total_amount, 2, '.', ''));
        $this->assertSame('module', $order->snapshot['target_type']);
        $this->assertSame($accounting->id, (int) $order->snapshot['target_id']);
        $this->assertSame(0, Entitlement::query()->count());

        $this->markPaid($order);
        app(EducationFulfillmentService::class)->syncOrder($order->fresh());
        app(EducationFulfillmentService::class)->syncOrder($order->fresh());
        $this->assertSame(1, Entitlement::query()->where('source_order_id', $order->id)->count());

        try {
            app(EducationCheckoutService::class)->placeOrder($user, 'module', $accounting->id);
            $this->fail('خرید تکراری ماژول باید رد شود.');
        } catch (ValidationException) {
            $access = app(EducationAccessService::class);
            $this->assertTrue($access->canAccessModule($user, $accounting));
            $this->assertFalse($access->canAccessModule($user, $warehouse));
        }

        $this->actingAs($user)
            ->get(route('education.courses.show', ['course' => $course->slug, 'open' => $accounting->id]))
            ->assertOk()
            ->assertSee('دسترسی فعال')
            ->assertSee('مشاهده آموزش‌ها')
            ->assertSee(route('education.videos.watch', ['video' => $paid->slug]))
            ->assertDontSee(route('education.videos.watch', ['video' => $otherVideo->slug]));

        $download = URL::temporarySignedRoute('education.download', now()->addMinutes(5), ['video' => $paid->id]);
        $this->actingAs($user)->get($download)->assertOk();

        $other = User::factory()->create(['phone' => '09120000002']);
        $this->actingAs($other)->get($download)->assertForbidden();
        $this->actingAs($other)
            ->get(route('education.courses.show', ['course' => $course->slug]))
            ->assertDontSee(route('education.videos.watch', ['video' => $paid->slug]));

        $this->actingAs($user)->get(route('education.account'))
            ->assertOk()
            ->assertSee($accounting->title)
            ->assertSee($course->title)
            ->assertDontSee($warehouse->title);
    }

    public function test_software_grant_opens_the_module_and_refund_closes_the_purchase(): void
    {
        [$course, $accounting, $warehouse] = $this->course();
        $user = User::factory()->create(['phone' => '09120000003']);
        app(EducationAccessService::class)->grant(
            $user,
            'module',
            $accounting->id,
            EducationSource::SOFTWARE_PURCHASE,
            90,
            true,
            false,
            null,
            null,
            null,
            'خرید نرم‌افزار'
        );

        $this->actingAs($user)
            ->get(route('education.courses.show', ['course' => $course->slug]))
            ->assertSee('دسترسی فعال')
            ->assertSee($warehouse->title)
            ->assertSee('خرید آموزش این ماژول');

        $buyer = User::factory()->create(['phone' => '09120000004']);
        $order = app(EducationCheckoutService::class)->placeOrder($buyer, 'module', $warehouse->id);
        $this->markPaid($order);
        app(EducationFulfillmentService::class)->syncOrder($order->fresh());
        $this->assertTrue(app(EducationAccessService::class)->canAccessModule($buyer, $warehouse));

        $order->update([
            'status' => Order::STATUS_REFUNDED,
            'payment_status' => Order::PAYMENT_REFUNDED,
        ]);
        app(EducationFulfillmentService::class)->syncOrder($order->fresh());

        $this->assertFalse(app(EducationAccessService::class)->canAccessModule($buyer, $warehouse));
        $this->actingAs($buyer)
            ->get(route('education.courses.show', ['course' => $course->slug]))
            ->assertSee('قفل است')
            ->assertSee('لغو یا بازگشت سفارش');
    }

    public function test_guest_buy_returns_to_the_same_module_after_login(): void
    {
        [$course, $accounting] = $this->course();

        $this->get(route('education.courses.show', ['course' => $course->slug]));
        \Livewire\Livewire::test(\Packages\Education\Http\Livewire\Public\CoursePage::class, ['course' => $course])
            ->call('buyModule', $accounting->id)
            ->assertRedirect(route('login'));

        $this->assertStringContainsString(
            'buy_module='.$accounting->id,
            (string) session('url.intended')
        );
    }

    /**
     * @return array{0: Course, 1: Module, 2: Module, 3: Video, 4: Video, 5: Video}
     */
    private function course(): array
    {
        $category = Category::query()->create(['name' => 'آموزش سپیدار', 'slug' => 'sepidar-sale', 'is_active' => true]);
        $course = Course::query()->create([
            'category_id' => $category->id,
            'title' => 'آموزش ویدیویی سپیدار',
            'slug' => 'amoozesh-sepidar-test',
            'description' => 'معرفی دوره',
            'level' => 'all',
            'price' => 0,
            'price_on_request' => true,
            'sale_enabled' => true,
            'is_published' => true,
        ]);
        $accounting = Module::query()->create([
            'course_id' => $course->id,
            'title' => 'آموزش ماژول حسابداری',
            'slug' => 'accounting',
            'description' => 'سند و گزارش',
            'price' => 200,
            'sale_enabled' => true,
            'is_published' => true,
        ]);
        $chapter = Chapter::query()->create([
            'module_id' => $accounting->id,
            'title' => 'ثبت اسناد',
            'is_published' => true,
            'sale_enabled' => true,
            'price' => 0,
        ]);
        $intro = Video::query()->create([
            'chapter_id' => $chapter->id,
            'title' => 'معرفی رایگان دوره سپیدار',
            'slug' => 'intro-sepidar',
            'provider' => 'local',
            'playback_type' => 'file',
            'price' => 0,
            'is_free' => true,
            'sale_enabled' => false,
            'is_published' => true,
        ]);
        $paid = Video::query()->create([
            'chapter_id' => $chapter->id,
            'title' => 'ثبت سند حسابداری',
            'slug' => 'paid-doc',
            'provider' => 'local',
            'playback_type' => 'file',
            'price' => 30,
            'sale_enabled' => true,
            'is_published' => true,
            'allow_download' => false,
        ]);
        $course->update(['intro_video_id' => $intro->id]);

        $warehouse = Module::query()->create([
            'course_id' => $course->id,
            'title' => 'آموزش ماژول انبار',
            'slug' => 'warehouse',
            'price' => 150,
            'sale_enabled' => true,
            'is_published' => true,
        ]);
        $warehouseChapter = Chapter::query()->create([
            'module_id' => $warehouse->id,
            'title' => 'رسید انبار',
            'is_published' => true,
            'sale_enabled' => true,
            'price' => 0,
        ]);
        $other = Video::query()->create([
            'chapter_id' => $warehouseChapter->id,
            'title' => 'رسید ورود کالا',
            'slug' => 'warehouse-receipt',
            'provider' => 'local',
            'playback_type' => 'file',
            'price' => 15,
            'sale_enabled' => true,
            'is_published' => true,
        ]);

        return [$course, $accounting, $warehouse, $intro, $paid, $other];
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
        VideoFile::query()->create([
            'video_id' => $video->id,
            'disk' => 'local',
            'path' => $path,
            'original_name' => $video->slug.'.mp4',
            'mime' => 'video/mp4',
            'size_bytes' => 10,
            'status' => 'ready',
            'is_current' => true,
        ]);
    }
}

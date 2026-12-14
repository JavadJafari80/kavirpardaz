<?php

namespace Packages\Education\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Packages\Education\Models\Category;
use Packages\Education\Models\Chapter;
use Packages\Education\Models\Course;
use Packages\Education\Models\Entitlement;
use Packages\Education\Models\Module;
use Packages\Education\Models\Video;
use Packages\Education\Services\EducationAccessService;
use Packages\Education\Services\EducationCheckoutService;
use Packages\Education\Services\EducationCourseBundleService;
use Packages\Education\Services\EducationFulfillmentService;
use Packages\Education\Support\EducationSource;
use Packages\Sales\Models\Order;
use Tests\TestCase;

class EducationCourseBundleTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_price_matches_the_server_order_and_ignores_browser_amounts(): void
    {
        [$course, $modules] = $this->course([100, 200, 300]);
        $this->outsider($course, 9000);
        Module::query()->create([
            'course_id' => $course->id,
            'title' => 'ماژول خاموش',
            'slug' => 'closed-module',
            'price' => 5000,
            'sale_enabled' => false,
            'is_published' => true,
        ]);

        $quote = app(EducationCourseBundleService::class)->quote($course->fresh());
        $this->assertSame('ready', $quote['status']);
        $this->assertSame('600.00', $quote['total']);
        $this->assertSame(
            [$modules[0]->id, $modules[1]->id, $modules[2]->id],
            $quote['module_ids']
        );

        $this->get(route('education.index'))
            ->assertOk()
            ->assertSee('600 تومان')
            ->assertSee('3 ماژول')
            ->assertSee('شامل تمام ماژول‌های فعلی دوره')
            ->assertSee('خرید یکجای دوره');

        $user = User::factory()->create(['phone' => '09121000001']);
        request()->merge(['amount' => '1', 'total_amount' => '1', 'module_ids' => [999]]);
        $order = app(EducationCheckoutService::class)->placeCourseBundle($user, $course->fresh());

        $this->assertSame('600.00', $this->money($order->total_amount));
        $this->assertSame('course_bundle', $order->snapshot['purchase_type']);
        $this->assertSame($quote['module_ids'], $order->snapshot['module_ids']);
        $this->assertSame('100.00', $order->snapshot['modules'][0]['amount']);
        $this->assertSame(0, Entitlement::query()->count());
        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->status);
    }

    public function test_payment_opens_only_snapshot_modules_and_future_videos_of_those_modules(): void
    {
        [$course, $modules] = $this->course([100, 200, 300]);
        $user = User::factory()->create(['phone' => '09121000002']);
        $checkout = app(EducationCheckoutService::class);
        $access = app(EducationAccessService::class);
        $order = $checkout->placeCourseBundle($user, $course->fresh());

        $this->assertFalse($access->canAccessModule($user, $modules[0]->fresh()));

        $this->markPaid($order);
        app(EducationFulfillmentService::class)->syncOrder($order->fresh());
        app(EducationFulfillmentService::class)->syncOrder($order->fresh());

        foreach ($modules as $module) {
            $this->assertTrue($access->canAccessModule($user, $module->fresh()));
        }
        $this->assertSame(3, Entitlement::query()->where('source_order_id', $order->id)->count());
        $this->assertSame(0, Entitlement::query()->where('subject_type', 'course')->count());
        $this->assertSame(EducationSource::COURSE_BUNDLE, Entitlement::query()->first()->source);

        $modules[0]->update(['price' => 9999]);
        $order->refresh();
        $this->assertSame('600.00', $this->money($order->total_amount));
        $this->assertSame('100.00', $order->snapshot['modules'][0]['amount']);
        $this->assertTrue($access->canAccessModule($user, $modules[0]->fresh()));

        $chapter = Chapter::query()->create([
            'module_id' => $modules[0]->id,
            'title' => 'فصل جدید',
            'price' => 0,
            'sale_enabled' => true,
            'is_published' => true,
        ]);
        $video = Video::query()->create([
            'chapter_id' => $chapter->id,
            'title' => 'ویدیوی آینده حسابداری',
            'slug' => 'future-video',
            'provider' => 'local',
            'playback_type' => 'file',
            'price' => 40,
            'sale_enabled' => true,
            'is_published' => true,
            'allow_download' => false,
        ]);
        $this->assertTrue($access->canStream($user, $video->fresh('chapter.module.course')));
        $this->assertSame(3, Entitlement::query()->where('source_order_id', $order->id)->count());

        $later = Module::query()->create([
            'course_id' => $course->id,
            'title' => 'ماژول آینده',
            'slug' => 'future-module',
            'price' => 80,
            'sale_enabled' => true,
            'is_published' => true,
        ]);
        $this->assertFalse($access->canAccessModule($user, $later));

        $this->actingAs($user)->get(route('education.account'))
            ->assertOk()
            ->assertSee($modules[0]->title)
            ->assertSee($modules[1]->title)
            ->assertSee($modules[2]->title)
            ->assertSee('ویدیوی آینده حسابداری')
            ->assertSee('خرید یکجای دوره')
            ->assertDontSee('ماژول آینده');

        $this->actingAs($user)
            ->get(route('education.courses.show', ['course' => $course->slug]))
            ->assertOk()
            ->assertSee('دسترسی فعال')
            ->assertSee('ماژول آینده')
            ->assertSee('قفل است');

        $solo = $checkout->placeOrder($user, 'module', $later->id);
        $this->assertSame('80.00', $this->money($solo->total_amount));
        $this->assertFalse($access->canAccessModule($user, $later->fresh()));
        $this->markPaid($solo);
        $this->assertTrue($access->canAccessModule($user, $later->fresh()));
    }

    public function test_bundle_refund_keeps_an_earlier_independent_purchase_and_does_not_duplicate_it(): void
    {
        [$course, $modules] = $this->course([100, 200, 300]);
        $user = User::factory()->create(['phone' => '09121000003']);
        $checkout = app(EducationCheckoutService::class);
        $access = app(EducationAccessService::class);

        $owned = $checkout->placeOrder($user, 'module', $modules[0]->id);
        $this->markPaid($owned);

        $bundle = $checkout->placeCourseBundle($user, $course->fresh());
        $this->assertSame('500.00', $this->money($bundle->total_amount));
        $this->assertSame([$modules[1]->id, $modules[2]->id], $bundle->snapshot['module_ids']);
        $this->assertSame(1, Entitlement::query()->where('subject_id', $modules[0]->id)->count());

        $this->actingAs($user)->get(route('education.index'))
            ->assertSee('500 تومان')
            ->assertSee('ماژول‌هایی که قبلاً خریده‌اید در این مبلغ نیست.');

        $this->markPaid($bundle);
        $this->assertSame(1, Entitlement::query()->where('subject_type', 'module')->where('subject_id', $modules[0]->id)->count());
        $this->assertTrue($access->canAccessModule($user, $modules[1]->fresh()));

        $bundle->update([
            'status' => Order::STATUS_REFUNDED,
            'payment_status' => Order::PAYMENT_REFUNDED,
        ]);
        app(EducationFulfillmentService::class)->syncOrder($bundle->fresh());

        $this->assertTrue($access->canAccessModule($user, $modules[0]->fresh()));
        $this->assertFalse($access->canAccessModule($user, $modules[1]->fresh()));
        $this->assertFalse($access->canAccessModule($user, $modules[2]->fresh()));
        $this->assertSame(1, Entitlement::query()->where('source_order_id', $owned->id)->whereNull('revoked_at')->count());
        $this->assertSame(0, Entitlement::query()->where('source_order_id', $bundle->id)->whereNull('revoked_at')->count());
    }

    public function test_unpaid_and_cancelled_orders_grant_nothing(): void
    {
        [$course, $modules] = $this->course([100, 200, 300]);
        $user = User::factory()->create(['phone' => '09121000004']);
        $order = app(EducationCheckoutService::class)->placeCourseBundle($user, $course->fresh());
        $order->update(['status' => Order::STATUS_CANCELLED]);
        app(EducationFulfillmentService::class)->syncOrder($order->fresh());

        $this->assertSame(0, Entitlement::query()->count());
        $this->assertFalse(app(EducationAccessService::class)->canAccessModule($user, $modules[0]->fresh()));
    }

    public function test_discount_percent_reduces_the_module_total_for_the_list_and_the_order(): void
    {
        [$course] = $this->course([100, 200, 300]);
        $course->update(['discount_percent' => 10]);

        $sum = app(EducationCourseBundleService::class)->moduleSum($course->fresh());
        $this->assertSame('600.00', $sum['base']);
        $this->assertSame('540.00', $sum['total']);
        $this->assertSame('10.00', $sum['percent']);

        $user = User::factory()->create(['phone' => '09121000009']);
        $order = app(EducationCheckoutService::class)->placeCourseBundle($user, $course->fresh());
        $this->assertSame('540.00', $this->money($order->total_amount));
        $this->assertSame('90.00', $order->snapshot['modules'][0]['amount']);
        $this->assertSame('270.00', $order->snapshot['modules'][2]['amount']);

        $course->update(['sale_starts_at' => now()->addDay()]);
        $later = app(EducationCourseBundleService::class)->moduleSum($course->fresh());
        $this->assertNull($later['percent']);
        $this->assertSame('600.00', $later['total']);
    }

    public function test_inquiry_or_empty_courses_do_not_show_a_partial_price_or_buy_button(): void
    {
        [$inquiry] = $this->course([100, 200]);
        Module::query()->create([
            'course_id' => $inquiry->id,
            'title' => 'ماژول استعلامی',
            'slug' => 'ask-module',
            'price' => 0,
            'price_on_request' => true,
            'sale_enabled' => true,
            'is_published' => true,
        ]);
        Module::query()->create([
            'course_id' => $inquiry->id,
            'title' => 'پیش‌نویس استعلامی',
            'slug' => 'draft-ask',
            'price' => 0,
            'price_on_request' => true,
            'sale_enabled' => true,
            'is_published' => false,
        ]);

        $quote = app(EducationCourseBundleService::class)->quote($inquiry->fresh());
        $this->assertSame('inquiry', $quote['status']);
        $this->get(route('education.index'))
            ->assertOk()
            ->assertSee('استعلام قیمت دوره')
            ->assertDontSee('خرید یکجای دوره')
            ->assertDontSee('300 تومان');

        $user = User::factory()->create(['phone' => '09121000005']);
        try {
            app(EducationCheckoutService::class)->placeCourseBundle($user, $inquiry->fresh());
            $this->fail('خرید دوره استعلامی نباید سفارش بسازد.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('خرید یکجای', collect($exception->errors())->flatten()->implode(' '));
        }
        $this->assertSame(0, Order::query()->count());

        Course::query()->create([
            'category_id' => $inquiry->category_id,
            'title' => 'دوره خالی',
            'slug' => 'empty-course',
            'level' => 'all',
            'price' => 999,
            'sale_enabled' => true,
            'is_published' => true,
        ]);
        $inquiry->update(['is_published' => false]);

        $this->get(route('education.index'))
            ->assertOk()
            ->assertDontSee('خرید یکجای دوره')
            ->assertDontSee('999 تومان')
            ->assertDontSee('استعلام قیمت دوره');
    }

    /**
     * @param  list<int>  $prices
     * @return array{0: Course, 1: list<Module>}
     */
    private function course(array $prices): array
    {
        $category = Category::query()->create([
            'name' => 'آموزش سپیدار',
            'slug' => 'bundle-cat-'.count($prices).'-'.Course::query()->count(),
            'is_active' => true,
        ]);
        $course = Course::query()->create([
            'category_id' => $category->id,
            'title' => 'آموزش ویدیویی سپیدار',
            'slug' => 'bundle-course-'.Course::query()->count(),
            'level' => 'all',
            'price' => 1,
            'sale_enabled' => true,
            'is_published' => true,
        ]);
        $modules = [];
        foreach ($prices as $index => $price) {
            $modules[] = Module::query()->create([
                'course_id' => $course->id,
                'title' => 'ماژول '.($index + 1),
                'slug' => 'bundle-module-'.$course->id.'-'.$index,
                'price' => $price,
                'sale_enabled' => true,
                'is_published' => true,
            ]);
        }

        return [$course, $modules];
    }

    private function outsider(Course $course, int $price): Module
    {
        $other = Course::query()->create([
            'category_id' => $course->category_id,
            'title' => 'دوره دیگر',
            'slug' => 'other-course-'.$course->id,
            'level' => 'all',
            'price' => 1,
            'sale_enabled' => true,
            'is_published' => true,
        ]);

        return Module::query()->create([
            'course_id' => $other->id,
            'title' => 'ماژول دوره دیگر',
            'slug' => 'outsider-'.$course->id,
            'price' => $price,
            'sale_enabled' => true,
            'is_published' => true,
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

    private function money(mixed $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }
}

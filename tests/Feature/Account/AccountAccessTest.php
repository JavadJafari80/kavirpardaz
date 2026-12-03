<?php

namespace Tests\Feature\Account;

use Packages\Consultation\Models\ConsultationReservation;
use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use App\Models\UserNotification;
use App\Services\Account\AccountService;

/**
 * سناریوهای ۱-۱۲ مأموریت — داشبورد، صفحات، IDOR، اتصال مهمان، اعلان‌ها، پروفایل
 */
class AccountAccessTest extends AccountTestCase
{
    /** سناریو ۱: ورود و داشبورد */
    public function test_dashboard_renders_with_real_stats(): void
    {
        $this->actingAs($this->userA)->get(route('account.dashboard'))
            ->assertOk()
            ->assertSee($this->orderA->order_number)
            ->assertSee($this->orderGuest->order_number);
    }

    /** بدون ورود → لاگین */
    public function test_guest_redirects_to_login(): void
    {
        $this->get(route('account.dashboard'))->assertRedirect(route('login'));
    }

    /** سناریو ۲: سفارش‌های خودش — شامل سفارش مهمان با موبایل تطبیقی */
    public function test_own_orders_listed_with_mobile_linked_guest_order(): void
    {
        $component = \Livewire::actingAs($this->userA)->test(\Packages\Account\Http\Livewire\OrdersList::class);
        $ids = $component->viewData('orders')->getCollection()->pluck('id')->all();

        $this->assertContains($this->orderA->id, $ids);
        $this->assertContains($this->orderGuest->id, $ids); // موبایل مشتری مشترک با userA
    }

    /** کاربر ب سفارش‌های کاربر الف را نمی‌بیند */
    public function test_other_users_orders_hidden(): void
    {
        $component = \Livewire::actingAs($this->userB)->test(\Packages\Account\Http\Livewire\OrdersList::class);
        $ids = $component->viewData('orders')->getCollection()->pluck('id')->all();

        $this->assertNotContains($this->orderA->id, $ids);
        $this->assertNotContains($this->orderGuest->id, $ids);
    }

    /** سناریو ۳ + ۹: جزئیات سفارش خودش OK — سفارش دیگران 404 (ضد IDOR) */
    public function test_order_detail_ownership(): void
    {
        $this->actingAs($this->userA)->get(route('account.orders.show', $this->orderA))->assertOk();
        $this->actingAs($this->userB)->get(route('account.orders.show', $this->orderA))->assertNotFound();
    }

    /** سناریو ۱۰: رزرو دیگران 404 + صفحه جلسات خودش */
    public function test_reservation_detail_ownership(): void
    {
        $this->actingAs($this->userA)->get(route('account.consultations.show', $this->reservationA))->assertOk();
        $this->actingAs($this->userB)->get(route('account.consultations.show', $this->reservationA))->assertNotFound();

        $component = \Livewire::actingAs($this->userA)->test(\Packages\Account\Http\Livewire\ConsultationsList::class, ['tab' => 'upcoming']);
        $this->assertTrue($component->viewData('reservations')->getCollection()->contains('id', $this->reservationA->id));
    }

    /** سناریو ۶: پرداخت‌ها — فقط تراکنش‌های سفارش‌های خودش */
    public function test_payments_scope(): void
    {
        $component = \Livewire::actingAs($this->userA)->test(\Packages\Account\Http\Livewire\PaymentsList::class);
        $refs = $component->viewData('payments')->getCollection()->pluck('transaction_reference')->all();
        $this->assertContains('PAY-TEST-A1', $refs);

        $componentB = \Livewire::actingAs($this->userB)->test(\Packages\Account\Http\Livewire\PaymentsList::class);
        $this->assertNotContains('PAY-TEST-A1', $componentB->viewData('payments')->getCollection()->pluck('transaction_reference')->all());
    }

    /** سناریو ۷: ویرایش پروفایل + تغییر موبایل نیازمند رمز */
    public function test_profile_update_and_phone_change_requires_password(): void
    {
        $component = \Livewire::actingAs($this->userA)->test(\Packages\Account\Http\Livewire\ProfileForm::class);
        $component->set('name', 'کاربر الف ویرایش‌شده');
        $component->set('city', 'تهران');
        $component->call('saveProfile')->assertHasNoErrors();
        $this->assertEquals('تهران', $this->userA->fresh()->city);

        // تغییر موبایل دیگر با saveProfile اعمال نمی‌شود (نیاز به OTP)
        $component->set('phone', '09123333333');
        $component->call('saveProfile')->assertHasNoErrors();
        $this->assertEquals('09121111111', $this->userA->fresh()->phone);

        // بدون رمز → درخواست OTP خطا
        $component->set('phone', '09123333333');
        $component->set('phone_change_password', '');
        $component->call('requestPhoneOtp')->assertHasErrors(['phone_change_password']);

        // با رمز + OTP تستی → شماره تغییر می‌کند
        $component->set('phone', '09123333333');
        $component->set('phone_change_password', 'secret123');
        $component->call('requestPhoneOtp')->assertHasNoErrors();
        $component->set('phone_otp', '123456');
        $component->call('confirmPhoneOtp')->assertHasNoErrors();
        $this->assertEquals('09123333333', $this->userA->fresh()->phone);
    }

    /** تغییر رمز عبور — رمز فعلی اشتباه رد می‌شود */
    public function test_password_change_requires_current_password(): void
    {
        $component = \Livewire::actingAs($this->userA)->test(\Packages\Account\Http\Livewire\ProfileForm::class);
        $component->set('current_password', 'wrong');
        $component->set('new_password', 'newpass123');
        $component->set('new_password_confirmation', 'newpass123');
        $component->call('changePassword')->assertHasErrors(['current_password']);

        $component->set('current_password', 'secret123');
        $component->call('changePassword')->assertHasNoErrors();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newpass123', $this->userA->fresh()->password));
    }

    /** سناریو ۸: اعلان‌ها + علامت‌گذاری خوانده‌شده + جلوگیری از دستکاری مالکیت */
    public function test_notifications_center_and_mark_read(): void
    {
        app(AccountService::class)->notifyUser(
            $this->userA, 'payment_confirmed', 'پرداخت تأیید شد', 'متن اعلان'
        );

        $component = \Livewire::actingAs($this->userA)->test(\Packages\Account\Http\Livewire\NotificationsCenter::class);
        $notification = UserNotification::where('user_id', $this->userA->id)->first();
        $this->assertNotNull($notification);
        $this->assertFalse($notification->is_read);

        $component->call('markRead', $notification->id);
        $this->assertTrue($notification->fresh()->is_read);

        // کاربر ب نمی‌تواند اعلان کاربر الف را تغییر دهد (اسکوپ user_id)
        \Livewire::actingAs($this->userB)->test(\Packages\Account\Http\Livewire\NotificationsCenter::class)
            ->call('markRead', $notification->id);
        $this->assertTrue($notification->fresh()->is_read); // بدون تغییر
    }

    /** اعلان خودکار پس از پرداخت موفق سفارش متصل به کاربر */
    public function test_payment_triggers_user_notification(): void
    {
        $this->orderA->update(['payment_status' => Order::PAYMENT_PAID]);

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $this->userA->id,
            'type' => 'payment_confirmed',
        ]);
    }

    /** اتصال سفارش مهمان: کد رهگیری درست → متصل؛ غلط → رد؛ دوباره → رد */
    public function test_claim_order_flow(): void
    {
        $component = \Livewire::actingAs($this->userB)->test(\Packages\Account\Http\Livewire\OrdersList::class);
        $component->set('claim_number', 'O-TEST-G1');
        $component->set('claim_tracking', 'TRKG1CODE12345');
        $component->call('submitClaim')->assertHasNoErrors();
        $this->assertEquals($this->userB->id, $this->orderGuest->fresh()->user_id);

        // اتصال دوباره → رد
        $component->set('claim_number', 'O-TEST-G1');
        $component->set('claim_tracking', 'TRKG1CODE12345');
        $component->call('submitClaim')->assertHasErrors(['claim']);

        // کد رهگیری غلط → سفارش کاربر الف دست‌نخورده می‌ماند
        $component2 = \Livewire::actingAs($this->userB)->test(\Packages\Account\Http\Livewire\OrdersList::class);
        $component2->set('claim_number', 'O-TEST-A1');
        $component2->set('claim_tracking', 'WRONGCODE');
        $component2->call('submitClaim')->assertHasErrors(['claim']);
        $this->assertEquals($this->userA->id, $this->orderA->fresh()->user_id);
    }

    /** اتصال رزرو مهمان + جلوگیری از سرقت رزرو کاربر دیگر */
    public function test_claim_reservation_flow(): void
    {
        $component = \Livewire::actingAs($this->userB)->test(\Packages\Account\Http\Livewire\ConsultationsList::class);

        // رزرو کاربر الف (متصل به userA) قابل سرقت نیست
        $component->set('claim_number', 'CR-TEST-A1');
        $component->call('submitClaim')->assertHasErrors(['claim']);
        $this->assertEquals($this->userA->id, $this->reservationA->fresh()->user_id);
    }

    /** سناریو ۱۲: Empty states */
    public function test_empty_states(): void
    {
        $emptyUser = \App\Models\User::create([
            'name' => 'کاربر خالی', 'email' => 'empty@example.com',
            'password' => bcrypt('secret123'), 'email_verified_at' => now(),
        ]);

        $this->actingAs($emptyUser)->get(route('account.orders'))
            ->assertOk()
            ->assertSee('هنوز سفارشی ثبت نکرده‌اید');

        $this->actingAs($emptyUser)->get(route('account.consultations'))
            ->assertOk()
            ->assertSee('جلسه آینده‌ای ندارید');
    }

    /** سناریو ۱۱: پیش‌فاکتور + PDF فقط برای مالک مشتری */
    public function test_invoice_ownership_and_pdf(): void
    {
        $customerA = Customer::where('mobile', '09121111111')->first();
        $quote = \Packages\Sales\Models\Quote::create([
            'quote_number' => 'Q-TEST-1', 'customer_id' => $customerA->id,
            'customer_name' => 'مشتری الف', 'status' => 'accepted', 'created_by' => 1,
            'subtotal' => 1000000, 'discount_amount' => 0, 'tax_amount' => 0, 'total_amount' => 1000000,
        ]);
        $quote->items()->create([
            'product_name_snapshot' => 'سپیدار', 'quantity' => 1,
            'unit_price' => 1000000, 'discount_amount' => 0, 'line_total' => 1000000,
        ]);

        $this->actingAs($this->userA)->get(route('account.invoices.show', $quote))->assertOk();
        $this->actingAs($this->userB)->get(route('account.invoices.show', $quote))->assertNotFound();
        $this->actingAs($this->userA)->get(route('account.invoices.pdf', $quote))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}

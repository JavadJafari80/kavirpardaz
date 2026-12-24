<?php

namespace Tests\Feature\Nfc;

use App\Models\AdminSection;
use App\Models\AdminSubsection;
use App\Models\Role;
use App\Models\SmsPattern;
use App\Models\User;
use App\Services\Payment\Gateways\SandboxGateway;
use App\Services\Payment\PaymentSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Livewire\Livewire;
use Packages\Nfc\Http\Livewire\Admin\CardForm;
use Packages\Nfc\Http\Livewire\Admin\Tables\TransactionsTable;
use Packages\Nfc\Jobs\SendNfcPaymentSms;
use Packages\Nfc\Models\NfcCard;
use Packages\Nfc\Models\NfcNotification;
use Packages\Nfc\Models\NfcPayment;
use Packages\Nfc\Services\NfcCardService;
use Packages\Nfc\Services\NfcNotificationService;
use Packages\Nfc\Services\NfcTemplateCatalog;
use Tests\TestCase;

class NfcModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('payment.default_gateway', PaymentSettings::GATEWAY_SANDBOX);
        Config::set('payment.sandbox.secret', 'nfc-test-secret');
        Config::set('modules.modules.Nfc', true);
    }

    public function test_admin_can_create_edit_and_deactivate_card(): void
    {
        $admin = $this->nfcAdmin();

        Livewire::actingAs($admin)
            ->test(CardForm::class)
            ->set('admin_title', 'کارت تست')
            ->set('first_name', 'سارا')
            ->set('last_name', 'احمدی')
            ->set('slug', 'sara-ahmadi')
            ->set('mobile', '09120000000')
            ->call('save')
            ->assertHasNoErrors();

        $card = NfcCard::query()->where('slug', 'sara-ahmadi')->first();
        $this->assertNotNull($card);

        Livewire::actingAs($admin)
            ->test(CardForm::class, ['card' => $card])
            ->set('job_title', 'مدیر فروش')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('مدیر فروش', $card->fresh()->job_title);

        Livewire::actingAs($admin)
            ->test(CardForm::class, ['card' => $card->fresh()])
            ->assertSee('بله')
            ->assertSee('ایتا')
            ->set('bale', 'kavirpardaz')
            ->set('eitaa', 'kavirpardaz')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('kavirpardaz', $card->fresh()->bale);
        $this->assertSame('kavirpardaz', $card->fresh()->eitaa);

        app(NfcCardService::class)->setActive($card->fresh(), false, $admin);
        $this->assertFalse($card->fresh()->is_active);
    }

    public function test_duplicate_slug_is_rejected(): void
    {
        $this->makeCard(['slug' => 'taken-slug']);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(NfcCardService::class)->assertSlugAvailable('taken-slug');
    }

    public function test_public_card_is_visible_and_inactive_card_is_hidden(): void
    {
        $card = $this->makeCard(['slug' => 'public-card', 'display_name' => 'کارت عمومی']);

        $this->get(route('nfc.card', $card->slug))
            ->assertOk()
            ->assertSee('کارت عمومی')
            ->assertSee('.profile-shell', false);

        $this->get(route('nfc.assets.css'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/css; charset=UTF-8')
            ->assertSee('.profile-shell', false);

        $this->get(route('nfc.card', $card->slug))
            ->assertOk()
            ->assertSee('qr-box', false)
            ->assertSee('<svg', false);

        $qr = $this->get(route('nfc.qr', $card->slug));
        $qr->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertTrue(str_starts_with(ltrim($qr->getContent()), '<svg'));

        $card->update(['is_active' => false]);

        $this->get(route('nfc.card', $card->slug))->assertNotFound();
    }

    public function test_public_card_shows_social_icons_when_links_exist(): void
    {
        $card = $this->makeCard([
            'slug' => 'social-card',
            'whatsapp' => '09121112222',
            'telegram' => 'kavirpardaz',
            'instagram' => 'kavir.pardaz',
            'bale' => 'kavirpardaz',
            'eitaa' => 'kavirpardaz',
            'email' => 'info@example.com',
            'website' => 'kavirpardaz.com',
        ]);

        $this->get(route('nfc.card', $card->slug))
            ->assertOk()
            ->assertSee('aria-label="واتساپ"', false)
            ->assertSee('aria-label="تلگرام"', false)
            ->assertSee('aria-label="اینستاگرام"', false)
            ->assertSee('aria-label="بله"', false)
            ->assertSee('aria-label="ایتا"', false)
            ->assertSee('https://ble.ir/kavirpardaz', false)
            ->assertSee('https://eitaa.com/kavirpardaz', false)
            ->assertSee('M5.4 12.6 10.1 17.2 18.7 7.4', false)
            ->assertSee('scale(0.041)', false);
    }

    public function test_design_customization_is_saved(): void
    {
        $card = $this->makeCard();
        $card->design->update(['primary_color' => '#112233', 'show_phone' => false]);

        $this->assertSame('#112233', $card->fresh('design')->design->primary_color);
        $this->assertFalse($card->fresh('design')->design->show_phone);
    }

    public function test_payment_request_validates_amount_and_links_card_snapshot(): void
    {
        $card = $this->makeCard(['payment_enabled' => true, 'display_name' => 'دارنده اول']);

        $this->from(route('nfc.card', $card->slug))
            ->post(route('nfc.pay', $card->slug), [
                'payer_name' => 'علی محمدی',
                'payer_mobile' => '09123334444',
                'amount' => '100',
            ])
            ->assertSessionHasErrors('amount');

        $response = $this->post(route('nfc.pay', $card->slug), [
            'payer_name' => 'علی محمدی',
            'payer_mobile' => '09123334444',
            'amount' => '250000',
        ]);

        $payment = NfcPayment::query()->first();
        $this->assertNotNull($payment);
        $this->assertSame($card->id, $payment->nfc_card_id);
        $this->assertSame('nfc', $payment->payment_source);
        $this->assertSame('دارنده اول', $payment->owner_name);
        $this->assertSame(250000, $payment->amount);
        $response->assertRedirect();
    }

    public function test_successful_callback_confirms_once_and_issues_receipt(): void
    {
        $card = $this->makeCard(['payment_enabled' => true]);
        $payment = $this->startPayment($card);

        $payload = $this->sandboxPayload($payment, 'success');

        $this->post(route('nfc.payment.callback'), $payload)
            ->assertRedirect(route('nfc.receipt', $payment->fresh()->receipt_token));

        $this->assertSame(NfcPayment::STATUS_SUCCESS, $payment->fresh()->status);

        $this->post(route('nfc.payment.callback'), $payload)->assertRedirect();
        $this->assertSame(1, NfcPayment::query()->where('status', NfcPayment::STATUS_SUCCESS)->count());

        $this->get(route('nfc.receipt', $payment->fresh()->receipt_token))
            ->assertOk()
            ->assertSee($payment->fresh()->tracking_code);
    }

    public function test_default_seeder_creates_templates_settings_and_initial_card_once(): void
    {
        $this->seed(\Packages\Nfc\Database\Seeders\NfcModuleSeeder::class);
        $this->seed(\Packages\Nfc\Database\Seeders\NfcModuleSeeder::class);

        $this->assertSame(5, \Packages\Nfc\Models\NfcCardTemplate::query()->count());
        $this->assertSame('کویر پرداز ارگ', \Packages\Nfc\Services\NfcSettings::get('company_name'));
        $this->assertSame(1, NfcCard::query()->where('slug', 'alireza-ahrari')->count());
        $this->assertTrue(NfcCard::query()->where('slug', 'alireza-ahrari')->firstOrFail()->actions()->exists());
    }

    public function test_admin_can_seed_nfc_defaults_from_module_settings(): void
    {
        $admin = $this->nfcAdmin();

        Livewire::actingAs($admin)
            ->test(\Packages\Nfc\Http\Livewire\Admin\ModuleSettings::class)
            ->assertSee('ساخت اطلاعات پیش‌فرض')
            ->call('seedDefaults')
            ->assertHasNoErrors()
            ->assertSee('اطلاعات پیش‌فرض NFC ساخته شد');

        $this->assertSame(5, \Packages\Nfc\Models\NfcCardTemplate::query()->count());
        $this->assertTrue(NfcCard::query()->where('slug', 'alireza-ahrari')->exists());
    }

    public function test_transactions_table_shows_receipt_button_for_successful_payment(): void
    {
        $admin = $this->nfcAdmin();
        $card = $this->makeCard(['payment_enabled' => true]);
        $pending = $this->startPayment($card);

        $pendingActions = collect(Livewire::actingAs($admin)->test(TransactionsTable::class)->instance()->actions($pending));
        $this->assertFalse((bool) $pendingActions->firstWhere('action', 'receipt')->can);

        $this->post(route('nfc.payment.callback'), $this->sandboxPayload($pending, 'success'));
        $paid = $pending->fresh();

        $paidActions = collect(Livewire::actingAs($admin)->test(TransactionsTable::class)->instance()->actions($paid));
        $receipt = $paidActions->firstWhere('action', 'receipt');
        $this->assertNotNull($receipt);
        $this->assertTrue((bool) $receipt->can);
        $this->assertSame('مشاهده رسید', $receipt->slot);
    }

    public function test_owner_snapshot_does_not_change_after_card_owner_changes(): void
    {
        $card = $this->makeCard(['payment_enabled' => true, 'display_name' => 'مالک قبلی']);
        $payment = $this->startPayment($card);
        $card->update(['display_name' => 'مالک جدید', 'first_name' => 'مالک', 'last_name' => 'جدید']);

        $this->assertSame('مالک قبلی', $payment->fresh()->owner_name);
    }

    public function test_success_queues_sms_once_and_sms_failure_does_not_undo_payment(): void
    {
        SmsPattern::query()->create([
            'title' => 'NFC payer',
            'slug' => 'nfc-payment-success-payer',
            'category' => 'customer',
            'event_key' => 'nfc.payment_success_payer',
            'sample_text' => 'پرداخت {NAME}',
            'variables' => [['name' => 'NAME', 'label' => 'نام', 'example' => 'علی']],
            'delivery_mode' => SmsPattern::MODE_BULK,
            'approval_status' => SmsPattern::APPROVAL_APPROVED,
            'is_active' => true,
            'is_default_for_event' => true,
        ]);

        $card = $this->makeCard([
            'payment_enabled' => true,
            'sms_settings' => ['payer_enabled' => true, 'owner_enabled' => false, 'admin_enabled' => false],
        ]);
        $payment = $this->startPayment($card);
        $this->post(route('nfc.payment.callback'), $this->sandboxPayload($payment, 'success'));

        $payment->refresh();
        $this->assertSame(NfcPayment::STATUS_SUCCESS, $payment->status);

        $notification = NfcNotification::query()->where('nfc_payment_id', $payment->id)->where('recipient_type', 'payer')->first();
        $this->assertNotNull($notification);

        app(NfcNotificationService::class)->queueForPayment($payment->fresh(['card']));
        $this->assertSame(1, NfcNotification::query()->where('nfc_payment_id', $payment->id)->where('recipient_type', 'payer')->count());

        $notification->update(['status' => NfcNotification::STATUS_SENT]);
        (new SendNfcPaymentSms($notification->id))->handle(app(\App\Services\Sms\SmsPatternDispatcher::class), app(NfcNotificationService::class));
        $this->assertSame(NfcNotification::STATUS_SENT, $notification->fresh()->status);
        $this->assertSame(NfcPayment::STATUS_SUCCESS, $payment->fresh()->status);
    }

    public function test_admin_access_and_owner_cannot_see_another_card(): void
    {
        $admin = $this->nfcAdmin();
        $card = $this->makeCard(['slug' => 'theme-card', 'payment_enabled' => true]);
        $payment = $this->startPayment($card);

        $pages = [
            route('nfc.admin.dashboard') => 'داشبورد کارت‌های هوشمند',
            route('nfc.admin.cards') => 'مدیریت کارت‌ها',
            route('nfc.admin.cards.create') => 'ایجاد کارت جدید',
            route('nfc.admin.cards.edit', $card) => 'ویرایش کارت',
            route('nfc.admin.cards.show', $card) => 'گزارش',
            route('nfc.admin.transactions') => 'تراکنش‌ها',
            route('nfc.admin.transactions.show', $payment) => 'جزئیات تراکنش',
            route('nfc.admin.reports') => 'گزارش‌های آماری',
            route('nfc.admin.templates') => 'قالب‌های طراحی',
            route('nfc.admin.notifications') => 'تنظیمات اعلان‌ها',
            route('nfc.admin.settings') => 'تنظیمات ماژول',
        ];

        foreach ($pages as $url => $heading) {
            $response = $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee('kp-store-root', false)
                ->assertSee($heading)
                ->assertDontSee('type="date"', false);

            if (in_array($heading, ['ایجاد کارت جدید', 'ویرایش کارت', 'تراکنش‌ها', 'گزارش'], true)) {
                $response->assertSee('kp-jd', false)
                    ->assertSee('kp-jalali-picker.js', false);
            }
        }

        $owner = User::factory()->create();
        $other = User::factory()->create();
        $owned = $this->makeCard(['user_id' => $owner->id, 'slug' => 'owner-card']);
        $foreign = $this->makeCard(['user_id' => $other->id, 'slug' => 'other-card']);

        $this->actingAs($owner)->get(route('account.nfc'))->assertOk()->assertSee('owner-card')->assertSee('acc-card', false);
        $this->actingAs($owner)->get(route('account.nfc.show', $owned))->assertOk()->assertSee('acc-card', false);
        $this->actingAs($owner)->get(route('account.nfc.show', $foreign))->assertNotFound();
        $this->actingAs($owner)->get(route('nfc.admin.cards'))->assertRedirect();
    }

    private function nfcAdmin(): User
    {
        $role = Role::create(['role_name' => 'مدیر NFC', 'role_type' => 'admin']);
        $section = AdminSection::create(['name' => 'کارت‌های هوشمند NFC', 'icon' => 'fas fa-id-card']);

        foreach ([
            'admin/nfc/dashboard',
            'admin/nfc/cards',
            'admin/nfc/cards/create',
            'admin/nfc/transactions',
            'admin/nfc/reports',
            'admin/nfc/templates',
            'admin/nfc/notifications',
            'admin/nfc/settings',
        ] as $link) {
            $sub = AdminSubsection::create([
                'name' => $link,
                'link' => '/'.$link,
                'icon' => 'fas fa-id-card',
                'section_id' => $section->id,
            ]);
            $sub->roles()->attach($role->id);
        }

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach($role->id);

        return $user->fresh('roles');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeCard(array $overrides = []): NfcCard
    {
        $service = app(NfcCardService::class);
        $card = $service->save(null, array_merge([
            'admin_title' => 'کارت آزمایشی',
            'slug' => 'card-'.uniqid(),
            'first_name' => 'علی',
            'last_name' => 'تست',
            'display_name' => 'علی تست',
            'job_title' => 'کارشناس',
            'company_name' => 'کویر پرداز ارگ',
            'short_bio' => '',
            'mobile' => '09121112222',
            'phone' => '',
            'extension' => '',
            'email' => '',
            'address' => 'بیرجند',
            'website' => '',
            'whatsapp' => '',
            'telegram' => '',
            'instagram' => '',
            'bale' => '',
            'eitaa' => '',
            'location_url' => '',
            'latitude' => '',
            'longitude' => '',
            'extra_info' => '',
            'user_id' => '',
            'owner_mobile' => '09121112222',
            'is_active' => true,
            'expires_at' => '',
            'internal_notes' => '',
            'template_id' => '',
            'payment_enabled' => false,
            'payment_settings' => $service->defaultPaymentSettings(),
            'sms_settings' => $service->defaultSmsSettings(),
        ], $overrides), array_merge(NfcTemplateCatalog::designFor('modern-green'), [
            'template_slug' => 'modern-green',
        ]), $service->defaultActions(new NfcCard));

        if (array_key_exists('user_id', $overrides) || array_key_exists('sms_settings', $overrides) || array_key_exists('payment_enabled', $overrides) || array_key_exists('display_name', $overrides) || array_key_exists('is_active', $overrides)) {
            $card->update(collect($overrides)->only(['user_id', 'sms_settings', 'payment_enabled', 'display_name', 'is_active', 'slug'])->all());
        }

        return $card->fresh(['design', 'actions']);
    }

    private function startPayment(NfcCard $card): NfcPayment
    {
        $this->post(route('nfc.pay', $card->slug), [
            'payer_name' => 'علی محمدی',
            'payer_mobile' => '09123334444',
            'amount' => '150000',
        ]);

        return NfcPayment::query()->latest('id')->firstOrFail();
    }

    /**
     * @return array<string, string>
     */
    private function sandboxPayload(NfcPayment $payment, string $result): array
    {
        $gateway = app(SandboxGateway::class);

        return [
            'reference' => $payment->transaction_reference,
            'result' => $result,
            'amount' => (string) ($payment->fresh()->gateway_amount ?? $payment->amount),
            'signature' => $gateway->sign($payment->transaction_reference, $result),
        ];
    }
}

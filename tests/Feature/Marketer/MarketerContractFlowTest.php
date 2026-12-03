<?php

namespace Tests\Feature\Marketer;

use Packages\Marketing\Models\MarketerCommissionRate;
use Packages\Marketing\Models\MarketerContract;
use Packages\Marketing\Models\MarketerProfile;
use Packages\Catalog\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Packages\Marketing\Services\MarketerContractService;
use Packages\Marketing\Services\MarketerContractSettingsService;
use Packages\Marketing\Services\MarketerContractTemplateService;
use Packages\Marketing\Services\MarketerRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MarketerContractFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $marketer;

    private MarketerProfile $profile;

    private const IBAN = 'IR490000000000000000000000';

    private const NATIONAL_ID = '0123456789';

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->create(['role_name' => 'بازاریاب', 'role_type' => 'marketer']);
        Role::query()->create(['role_name' => 'مدیر کل', 'role_type' => 'admin']);
        Role::query()->create(['role_name' => 'کاربر عادی', 'role_type' => 'user']);

        $this->admin = User::factory()->create(['name' => 'مدیر', 'last_name' => 'سیستم']);
        UserRole::create([
            'user_id' => $this->admin->id,
            'role_id' => Role::where('role_type', 'admin')->first()->id,
        ]);

        $this->marketer = User::factory()->create([
            'name' => 'علی',
            'last_name' => 'بازاریاب',
            'phone' => '09123334455',
        ]);
        UserRole::create([
            'user_id' => $this->marketer->id,
            'role_id' => Role::where('role_type', 'marketer')->first()->id,
        ]);

        $this->profile = MarketerProfile::query()->create([
            'user_id' => $this->marketer->id,
            'status' => MarketerProfile::STATUS_GENERAL_CONTRACT_PENDING,
            'terms_accepted' => false,
        ]);

        foreach (['سپیدار', 'دشت', 'سپیدار ابری', 'راهکاران'] as $name) {
            Product::query()->create([
                'type' => Product::TYPE_SOFTWARE,
                'name' => $name,
                'slug' => 'contract-'.uniqid(),
                'price_type' => Product::PRICE_FIXED,
                'is_active' => true,
                'publish_status' => Product::PUBLISH_PUBLISHED,
            ]);
        }
    }

    public function test_admin_can_save_company_settings_and_unauthorized_cannot(): void
    {
        $service = app(MarketerContractSettingsService::class);
        $service->saveCompany([
            'company_name' => 'شرکت کویر پرداز ارگ',
            'registration_number' => '12345',
            'national_id' => '10101010101',
            'representative_name' => 'نماینده تست',
            'representative_title' => 'مدیرعامل',
            'address' => 'یزد',
            'phone' => '03512345678',
            'settlement_terms' => 'تسویه ماهانه',
        ], $this->admin);

        $this->assertTrue($service->isComplete());
        $this->assertSame('شرکت کویر پرداز ارگ', $service->company()['company_name']);

        $response = $this->actingAs($this->marketer)
            ->get(route('admin.marketer.contract-settings'));
        $this->assertTrue(in_array($response->status(), [302, 403], true));
        $this->assertNotSame(200, $response->status());
    }

    public function test_company_placeholders_are_rendered_in_general_contract(): void
    {
        $this->seedCompany();
        $this->completeMarketerProfile();

        $contract = app(MarketerContractService::class)->issueGeneralContract($this->profile->fresh(['user']), $this->admin);

        $this->assertStringContainsString('شرکت کویر پرداز ارگ', $contract->body_html);
        $this->assertStringContainsString('علی بازاریاب', $contract->body_html);
        $this->assertStringNotContainsString('%', strip_tags($contract->body_html));
        $this->assertNull($contract->rates_snapshot);
    }

    public function test_final_contract_requires_complete_data_and_rates(): void
    {
        $this->seedCompany();
        $this->expectException(ValidationException::class);
        app(MarketerContractService::class)->issueFinalContract($this->profile->fresh(['user']), $this->admin);
    }

    public function test_full_contract_acceptance_and_activation_flow(): void
    {
        $this->seedCompany();
        $this->completeMarketerProfile();
        $contracts = app(MarketerContractService::class);
        $registration = app(MarketerRegistrationService::class);

        $general = $contracts->issueGeneralContract($this->profile->fresh(['user']), $this->admin);
        $contracts->acceptGeneralContract($this->profile->fresh(), $general, '127.0.0.1', 'PHPUnit');
        $this->assertSame(MarketerProfile::STATUS_AWAITING_CONTACT, $this->profile->fresh()->status);

        $this->configureAllProductRates();
        $final = $contracts->issueFinalContract($this->profile->fresh(['user']), $this->admin);
        $this->assertSame(MarketerProfile::STATUS_FINAL_CONTRACT_PENDING, $this->profile->fresh()->status);
        $this->assertNotEmpty($final->rates_snapshot);
        $this->assertStringContainsString('پیوست اختصاصی', $final->body_html);

        try {
            $registration->approve($this->profile->fresh(), $this->marketer);
            $this->fail('Marketer must not be able to activate account');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_manager_cannot_activate_before_final_acceptance(): void
    {
        $this->seedCompany();
        $this->completeMarketerProfile();
        $contracts = app(MarketerContractService::class);
        $general = $contracts->issueGeneralContract($this->profile->fresh(['user']), $this->admin);
        $contracts->acceptGeneralContract($this->profile->fresh(), $general, '127.0.0.1', 'PHPUnit');
        $this->configureAllProductRates();
        $contracts->issueFinalContract($this->profile->fresh(['user']), $this->admin);

        $this->expectException(ValidationException::class);
        app(MarketerRegistrationService::class)->approve($this->profile->fresh(), $this->admin);
    }

    public function test_activation_after_final_acceptance_and_idempotent(): void
    {
        $this->seedCompany();
        $this->completeMarketerProfile();
        $contracts = app(MarketerContractService::class);
        $registration = app(MarketerRegistrationService::class);

        $general = $contracts->issueGeneralContract($this->profile->fresh(['user']), $this->admin);
        $contracts->acceptGeneralContract($this->profile->fresh(), $general, '127.0.0.1', 'PHPUnit');
        $this->configureAllProductRates();
        $final = $contracts->issueFinalContract($this->profile->fresh(['user']), $this->admin);
        $contracts->acceptFinalContract($this->profile->fresh(), $final, '127.0.0.1', 'PHPUnit');

        $this->assertSame(MarketerProfile::STATUS_MANAGER_APPROVAL_PENDING, $this->profile->fresh()->status);

        $registration->approve($this->profile->fresh(), $this->admin);
        $this->assertSame(MarketerProfile::STATUS_APPROVED, $this->profile->fresh()->status);

        // second approve is no-op
        $registration->approve($this->profile->fresh(), $this->admin);
        $this->assertSame(MarketerProfile::STATUS_APPROVED, $this->profile->fresh()->status);

        $this->actingAs($this->marketer)
            ->get(route('marketer.dashboard'))
            ->assertOk();
    }

    public function test_marketer_cannot_view_foreign_contract_pdf_or_operational_routes_before_approval(): void
    {
        $this->seedCompany();
        $this->completeMarketerProfile();
        $contracts = app(MarketerContractService::class);
        $general = $contracts->issueGeneralContract($this->profile->fresh(['user']), $this->admin);

        $other = User::factory()->create(['phone' => '09120001122']);
        UserRole::create([
            'user_id' => $other->id,
            'role_id' => Role::where('role_type', 'marketer')->first()->id,
        ]);
        MarketerProfile::query()->create([
            'user_id' => $other->id,
            'status' => MarketerProfile::STATUS_GENERAL_CONTRACT_PENDING,
        ]);

        $this->actingAs($other)
            ->get(route('affiliate.contracts.pdf', $general))
            ->assertForbidden();

        $this->actingAs($this->marketer)
            ->get(route('marketer.orders'))
            ->assertRedirect(route('affiliate.pending'));
    }

    public function test_company_snapshot_stays_stable_after_settings_change(): void
    {
        $this->seedCompany();
        $this->completeMarketerProfile();
        $contracts = app(MarketerContractService::class);
        $settings = app(MarketerContractSettingsService::class);

        $general = $contracts->issueGeneralContract($this->profile->fresh(['user']), $this->admin);
        $originalName = $general->company_snapshot['company_name'];

        $settings->saveCompany(array_merge($settings->company(), [
            'company_name' => 'شرکت جدید تست',
        ]), $this->admin);

        $this->assertSame($originalName, $general->fresh()->company_snapshot['company_name']);
        $this->assertSame('شرکت کویر پرداز ارگ', $originalName);
    }

    public function test_general_template_rejects_commission_percent(): void
    {
        $this->expectException(ValidationException::class);
        app(MarketerContractTemplateService::class)->publishGeneral(
            'bad',
            '<p>پورسانت ۱۰٪</p>',
            $this->admin
        );
    }

    public function test_pdf_download_for_owner(): void
    {
        $this->seedCompany();
        $this->completeMarketerProfile();
        $contract = app(MarketerContractService::class)->issueGeneralContract($this->profile->fresh(['user']), $this->admin);

        $this->actingAs($this->marketer)
            ->get(route('affiliate.contracts.pdf', $contract))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_marketer_cannot_see_other_marketer_rates_via_final_contract(): void
    {
        $this->seedCompany();
        $this->completeMarketerProfile();
        $contracts = app(MarketerContractService::class);
        $general = $contracts->issueGeneralContract($this->profile->fresh(['user']), $this->admin);
        $contracts->acceptGeneralContract($this->profile->fresh(), $general, '127.0.0.1', 'PHPUnit');
        $this->configureAllProductRates();
        $final = $contracts->issueFinalContract($this->profile->fresh(['user']), $this->admin);

        $other = User::factory()->create(['phone' => '09129998877']);
        UserRole::create([
            'user_id' => $other->id,
            'role_id' => Role::where('role_type', 'marketer')->first()->id,
        ]);
        MarketerProfile::query()->create([
            'user_id' => $other->id,
            'status' => MarketerProfile::STATUS_APPROVED,
            'terms_accepted' => true,
        ]);

        $this->actingAs($other)
            ->get(route('affiliate.contracts.pdf', $final))
            ->assertForbidden();
    }

    private function seedCompany(): void
    {
        app(MarketerContractSettingsService::class)->saveCompany([
            'company_name' => 'شرکت کویر پرداز ارگ',
            'registration_number' => '12345',
            'national_id' => '10101010101',
            'representative_name' => 'نماینده تست',
            'representative_title' => 'مدیرعامل',
            'address' => 'یزد، خیابان تست',
            'phone' => '03512345678',
            'settlement_terms' => 'تسویه پس از تأیید سفارش',
        ], $this->admin);
    }

    private function completeMarketerProfile(): void
    {
        app(MarketerContractService::class)->updateContractProfile($this->profile->fresh(['user']), [
            'name' => 'علی',
            'last_name' => 'بازاریاب',
            'father_name' => 'محمد',
            'national_id' => self::NATIONAL_ID,
            'address' => 'تهران، خیابان آزادی',
            'city' => 'تهران',
            'iban' => self::IBAN,
            'bank_account_holder' => 'علی بازاریاب',
            'iban_ownership_confirmed' => true,
        ]);
        $this->profile->refresh();
    }

    private function configureAllProductRates(): void
    {
        $items = Product::query()->where('is_active', true)->get()->map(function (Product $product, int $i) {
            return [
                'product_id' => $product->id,
                'cooperation_status' => $i === 3
                    ? MarketerCommissionRate::COOPERATION_EXCLUDED
                    : MarketerCommissionRate::COOPERATION_AGREED,
                'rate_percent' => $i === 3 ? null : (string) (5 + $i),
            ];
        })->all();

        app(MarketerContractService::class)->saveProductCooperations(
            $this->profile->fresh(['user']),
            $items,
            $this->admin
        );
    }
}

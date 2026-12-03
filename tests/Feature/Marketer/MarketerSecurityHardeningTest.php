<?php

namespace Tests\Feature\Marketer;

use App\Casts\CompatibleEncrypted;
use App\Models\AdminSection;
use App\Models\AdminSubsection;
use Packages\Marketing\Models\MarketerContract;
use Packages\Marketing\Models\MarketerPayoutRequest;
use Packages\Marketing\Models\MarketerProfile;
use Packages\Catalog\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Packages\Marketing\Services\MarketerContractService;
use Packages\Marketing\Services\MarketerContractSettingsService;
use Packages\Marketing\Services\MarketerRegistrationService;
use App\Services\Security\SensitiveIdentity;
use Database\Seeders\AdminSectionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MarketerSecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private const IBAN = 'IR490000000000000000000000';

    private const NATIONAL_ID = '0123456789';

    private User $admin;

    private User $marketer;

    private MarketerProfile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->create(['role_name' => 'بازاریاب', 'role_type' => 'marketer']);
        Role::query()->create(['role_name' => 'مدیر کل', 'role_type' => 'admin']);
        Role::query()->create(['role_name' => 'کاربر عادی', 'role_type' => 'user']);

        $this->admin = User::factory()->create(['name' => 'مدیر']);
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
        ]);

        foreach (['سپیدار', 'دشت', 'سپیدار ابری', 'راهکاران'] as $name) {
            Product::query()->create([
                'type' => Product::TYPE_SOFTWARE,
                'name' => $name,
                'slug' => 'sec-'.uniqid(),
                'price_type' => Product::PRICE_FIXED,
                'is_active' => true,
                'publish_status' => Product::PUBLISH_PUBLISHED,
            ]);
        }
    }

    public function test_reactivate_suspended_with_valid_final_contract(): void
    {
        $this->bringToApproved();
        $registration = app(MarketerRegistrationService::class);
        $registration->suspend($this->profile->fresh(), $this->admin, 'تعلیق موقت');

        $updated = $registration->reactivate($this->profile->fresh(), $this->admin);
        $this->assertSame(MarketerProfile::STATUS_APPROVED, $updated->status);
    }

    public function test_reactivate_rejected_without_final_contract_does_not_approve(): void
    {
        app(MarketerRegistrationService::class)->reject($this->profile->fresh(), $this->admin, 'ناقص');

        $updated = app(MarketerRegistrationService::class)->reactivate($this->profile->fresh(), $this->admin);

        $this->assertNotSame(MarketerProfile::STATUS_APPROVED, $updated->status);
        $this->assertSame(MarketerProfile::STATUS_GENERAL_CONTRACT_PENDING, $updated->status);
    }

    public function test_approve_requires_valid_acceptance_record(): void
    {
        $this->profile->update([
            'status' => MarketerProfile::STATUS_MANAGER_APPROVAL_PENDING,
            'final_contract_accepted_at' => now(),
        ]);

        $this->expectException(ValidationException::class);
        app(MarketerRegistrationService::class)->approve($this->profile->fresh(), $this->admin);
    }

    public function test_non_admin_cannot_call_management_services(): void
    {
        try {
            app(MarketerRegistrationService::class)->suspend($this->profile->fresh(), $this->marketer, 'x');
            $this->fail('expected 403');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        try {
            app(MarketerRegistrationService::class)->reactivate($this->profile->fresh(), $this->marketer);
            $this->fail('expected 403');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_national_id_and_iban_are_encrypted_at_rest_and_readable(): void
    {
        app(MarketerContractService::class)->updateContractProfile($this->profile->fresh(['user']), [
            'name' => 'علی',
            'last_name' => 'بازاریاب',
            'father_name' => 'محمد',
            'national_id' => self::NATIONAL_ID,
            'address' => 'تهران',
            'city' => 'تهران',
            'iban' => self::IBAN,
            'iban_ownership_confirmed' => true,
            'actor' => $this->marketer,
        ]);

        $profile = $this->profile->fresh();
        $raw = DB::table('marketer_profiles')->where('id', $profile->id)->first();

        $this->assertTrue(CompatibleEncrypted::isEncryptedPayload($raw->national_id));
        $this->assertTrue(CompatibleEncrypted::isEncryptedPayload($raw->iban));
        $this->assertNotSame(self::NATIONAL_ID, $raw->national_id);
        $this->assertNotSame(self::IBAN, $raw->iban);

        $this->assertSame(self::NATIONAL_ID, $profile->national_id);
        $this->assertSame(self::IBAN, $profile->iban);
        $this->assertSame(SensitiveIdentity::hash(self::NATIONAL_ID), $profile->national_id_hash);
    }

    public function test_encrypt_command_is_idempotent_for_plaintext_legacy_rows(): void
    {
        DB::table('marketer_profiles')->where('id', $this->profile->id)->update([
            'national_id' => self::NATIONAL_ID,
            'iban' => self::IBAN,
            'national_id_hash' => SensitiveIdentity::hash(self::NATIONAL_ID),
        ]);

        Artisan::call('marketer:encrypt-sensitive-identities');
        $first = DB::table('marketer_profiles')->where('id', $this->profile->id)->first();
        $this->assertTrue(CompatibleEncrypted::isEncryptedPayload($first->national_id));

        Artisan::call('marketer:encrypt-sensitive-identities');
        $second = DB::table('marketer_profiles')->where('id', $this->profile->id)->first();
        $this->assertSame($first->national_id, $second->national_id);
        $this->assertSame($first->iban, $second->iban);

        $this->assertSame(self::NATIONAL_ID, $this->profile->fresh()->national_id);
        $this->assertSame(self::IBAN, $this->profile->fresh()->iban);
    }

    public function test_previous_contract_snapshot_stable_after_profile_change(): void
    {
        $this->seedCompany();
        $this->completeProfile();
        $contracts = app(MarketerContractService::class);
        $general = $contracts->issueGeneralContract($this->profile->fresh(['user']), $this->admin);
        $bodyBefore = $general->body_html;
        $hashBefore = $general->body_hash;

        // Admin may change national id after final? before final still ok for marketer
        $contracts->updateContractProfile($this->profile->fresh(['user']), [
            'name' => 'علی',
            'last_name' => 'بازاریاب',
            'father_name' => 'محمد',
            'national_id' => self::NATIONAL_ID,
            'address' => 'آدرس جدید',
            'city' => 'تهران',
            'iban' => self::IBAN,
            'iban_ownership_confirmed' => true,
            'actor' => $this->marketer,
        ]);

        $fresh = $general->fresh();
        $this->assertSame($bodyBefore, $fresh->body_html);
        $this->assertSame($hashBefore, $fresh->body_hash);

        $pdf = $contracts->pdfResponse($fresh);
        $this->assertSame(200, $pdf->getStatusCode());
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
    }

    public function test_national_id_locked_after_final_acceptance_for_marketer(): void
    {
        $this->bringToApproved();

        $this->expectException(ValidationException::class);
        app(MarketerContractService::class)->updateContractProfile($this->profile->fresh(['user']), [
            'name' => 'علی',
            'last_name' => 'بازاریاب',
            'father_name' => 'محمد',
            'national_id' => '0499370899',
            'address' => 'تهران',
            'city' => 'تهران',
            'iban' => self::IBAN,
            'iban_ownership_confirmed' => true,
            'actor' => $this->marketer,
        ]);
    }

    public function test_admin_sections_seeder_preserves_custom_subsection(): void
    {
        $section = AdminSection::query()->create(['name' => 'سفارشی تست', 'icon' => 'fas fa-star']);
        $custom = AdminSubsection::query()->create([
            'section_id' => $section->id,
            'name' => 'منوی سفارشی',
            'link' => '/admin/custom-safe-link',
            'icon' => 'fas fa-cog',
        ]);

        $this->seed(AdminSectionsSeeder::class);

        $this->assertDatabaseHas('admin_subsections', [
            'id' => $custom->id,
            'link' => '/admin/custom-safe-link',
        ]);
        $this->assertDatabaseHas('admin_sections', [
            'id' => $section->id,
            'name' => 'سفارشی تست',
        ]);
    }

    public function test_legacy_payout_iban_remains_readable_after_cast(): void
    {
        $id = DB::table('marketer_payout_requests')->insertGetId([
            'request_number' => 'MP-TEST-1',
            'marketer_user_id' => $this->marketer->id,
            'amount' => 1000,
            'iban' => self::IBAN,
            'account_holder' => 'علی',
            'status' => MarketerPayoutRequest::STATUS_PENDING,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $request = MarketerPayoutRequest::query()->findOrFail($id);
        $this->assertSame(self::IBAN, $request->iban);
    }

    private function seedCompany(): void
    {
        app(MarketerContractSettingsService::class)->saveCompany([
            'company_name' => 'شرکت کویر پرداز ارگ',
            'registration_number' => '12345',
            'national_id' => '10101010101',
            'representative_name' => 'نماینده',
            'representative_title' => 'مدیرعامل',
            'address' => 'یزد',
            'phone' => '03512345678',
            'settlement_terms' => 'تسویه ماهانه',
        ], $this->admin);
    }

    private function completeProfile(): void
    {
        app(MarketerContractService::class)->updateContractProfile($this->profile->fresh(['user']), [
            'name' => 'علی',
            'last_name' => 'بازاریاب',
            'father_name' => 'محمد',
            'national_id' => self::NATIONAL_ID,
            'address' => 'تهران',
            'city' => 'تهران',
            'iban' => self::IBAN,
            'iban_ownership_confirmed' => true,
            'actor' => $this->marketer,
        ]);
        $this->profile->refresh();
    }

    private function bringToApproved(): void
    {
        $this->seedCompany();
        $this->completeProfile();
        $contracts = app(MarketerContractService::class);
        $registration = app(MarketerRegistrationService::class);

        $general = $contracts->issueGeneralContract($this->profile->fresh(['user']), $this->admin);
        $contracts->acceptGeneralContract($this->profile->fresh(), $general, '127.0.0.1', 'PHPUnit');

        $items = Product::query()->where('is_active', true)->get()->map(fn (Product $p, int $i) => [
            'product_id' => $p->id,
            'cooperation_status' => 'agreed',
            'rate_percent' => (string) (5 + $i),
        ])->all();
        $contracts->saveProductCooperations($this->profile->fresh(['user']), $items, $this->admin);

        $final = $contracts->issueFinalContract($this->profile->fresh(['user']), $this->admin);
        $contracts->acceptFinalContract($this->profile->fresh(), $final, '127.0.0.1', 'PHPUnit');
        $registration->approve($this->profile->fresh(), $this->admin);
        $this->profile->refresh();
    }
}

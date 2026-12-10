<?php

namespace Tests\Feature\Security;

use App\Http\Middleware\AdminMiddleware;
use Packages\Account\Http\Livewire\ProfileForm;
use App\Livewire\Admin\Profile\AdminProfile;
use Packages\Store\Http\Livewire\Admin\ProductForm;
use Packages\Customers\Models\Customer;
use Packages\Pricing\Models\PricingPlan;
use Packages\Sales\Models\Quote;
use App\Models\Role;
use App\Models\User;
use App\Services\Account\AccountService;
use Packages\Sales\Services\CheckoutService;
use Packages\Sales\Services\PhoneQuotes\PhoneQuoteService;
use Packages\Catalog\Database\Seeders\CatalogDemoSeeder;
use Packages\Pricing\Database\Seeders\PricingPlanDemoSeeder;
use Packages\Pricing\Database\Seeders\PricingSystemSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityRemediationTest extends TestCase
{
    use RefreshDatabase;

    private function attachRole(User $user, string $roleType): Role
    {
        $this->seed(RolesSeeder::class);
        $role = Role::where('role_type', $roleType)->firstOrFail();
        DB::table('user_role')->insertOrIgnore(['user_id' => $user->id, 'role_id' => $role->id]);

        return $role;
    }

    private function user(string $email): User
    {
        return User::create([
            'name' => 'Sec '.$email,
            'email' => $email,
            'password' => bcrypt('secret123'),
            'email_verified_at' => now(),
        ]);
    }

    private function middlewareAllows(User $user): bool
    {
        Auth::login($user);
        $passed = false;
        (new AdminMiddleware)->handle(Request::create('/admin/profile', 'GET'), function () use (&$passed) {
            $passed = true;

            return response('ok');
        });
        Auth::logout();

        return $passed;
    }

    public function test_sa01_admin_middleware_allows_staff_denies_customer_and_norole(): void
    {
        $customer = $this->user('sa01-c@example.com');
        $this->attachRole($customer, 'user');
        $this->assertFalse($this->middlewareAllows($customer->fresh()));

        $norole = $this->user('sa01-n@example.com');
        $this->assertFalse($this->middlewareAllows($norole));

        $admin = $this->user('sa01-a@example.com');
        $this->attachRole($admin, 'admin');
        $this->assertTrue($this->middlewareAllows($admin->fresh()));

        $support = $this->user('sa01-s@example.com');
        $this->attachRole($support, 'support');
        $this->assertTrue($this->middlewareAllows($support->fresh()));

        $this->get(route('admin.profile'))->assertRedirect(route('login'));
    }

    public function test_sa02_customer_cannot_access_or_mutate_admin_profile(): void
    {
        $customer = $this->user('sa02-c@example.com');
        $this->attachRole($customer, 'user');

        $this->actingAs($customer)->get(route('admin.profile'))->assertRedirect(route('403'));

        Livewire::actingAs($customer)
            ->test(AdminProfile::class)
            ->assertForbidden();
    }

    public function test_sa02_admin_can_access_profile(): void
    {
        $admin = $this->user('sa02-a@example.com');
        $this->attachRole($admin, 'admin');

        $this->actingAs($admin)->get(route('admin.profile'))->assertOk();

        Livewire::actingAs($admin)
            ->test(AdminProfile::class)
            ->set('name', 'Admin Updated')
            ->call('updateProfile')
            ->assertHasNoErrors();

        $this->assertSame('Admin Updated', $admin->fresh()->name);
    }

    public function test_sa03_payment_initiate_requires_tracking_pair(): void
    {
        $this->seed(CatalogDemoSeeder::class);
        $this->seed(PricingPlanDemoSeeder::class);
        $this->seed(PricingSystemSeeder::class);

        $plan = PricingPlan::where('slug', 'sepidar-price-calculator')->firstOrFail();
        $moduleIds = $plan->modules()->where('is_active', true)->get()
            ->filter(fn ($m) => method_exists($m, 'isSelectedByDefault') && $m->isSelectedByDefault())
            ->pluck('id')->all();

        $order = app(CheckoutService::class)->createOrder(
            $plan->slug, $moduleIds, [], null,
            [
                'name' => 'Buyer Test',
                'mobile' => '09127770001',
                'type' => 'individual',
                'national_id' => '0013542419',
                'address' => 'کرمان، خیابان آزادی، پلاک ۱',
                'postal_code' => '7613654111',
            ],
            null
        );

        $middleware = Route::getRoutes()->getByName('payment.initiate')->gatherMiddleware();
        $this->assertContains('web', $middleware);

        // Legacy ID-only path no longer matches the initiate route (needs orderNumber+trackingCode).
        $this->post('/payment/initiate/'.$order->id)->assertStatus(405);

        $this->post(route('payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => 'WRONGTRACK12',
        ]))->assertNotFound();

        $this->post(route('payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
            'amount' => '1',
        ]))->assertRedirect();

        $payment = $order->fresh()->payments()->latest('id')->first();
        $this->assertNotNull($payment);
        $this->assertSame((string) $order->total_amount, (string) $payment->amount);

        $count = $order->payments()->count();
        $this->post(route('payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]))->assertRedirect();
        $this->assertSame($count, $order->fresh()->payments()->count(), 'pending payment reused');
    }

    public function test_sa04_phone_requires_otp_before_binding(): void
    {
        $victimMobile = '09125550999';
        $customer = Customer::create([
            'full_name' => 'Victim',
            'mobile' => $victimMobile,
            'type' => Customer::TYPE_INDIVIDUAL,
            'status' => Customer::STATUS_ACTIVE,
        ]);
        $issuer = $this->user('sa04-i@example.com');
        $quote = Quote::create([
            'quote_number' => 'Q-OTP-'.Str::upper(Str::random(5)),
            'channel' => Quote::CHANNEL_PHONE_SUPPORT,
            'software_family' => Quote::FAMILY_SEPIDAR,
            'customer_id' => $customer->id,
            'customer_name' => 'Victim',
            'customer_phone' => $victimMobile,
            'status' => Quote::STATUS_SENT,
            'subtotal' => '1000.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '1000.00',
            'valid_until' => now()->addDays(3)->toDateString(),
            'issued_at' => now(),
            'public_token_hash' => hash('sha256', Str::random(32)),
            'created_by' => $issuer->id,
        ]);

        $attacker = $this->user('sa04-a@example.com');

        Livewire::actingAs($attacker)
            ->test(ProfileForm::class)
            ->set('phone', $victimMobile)
            ->set('name', 'Attacker')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $this->assertNull($attacker->fresh()->phone);
        $this->assertNull(app(AccountService::class)->findQuoteFor($attacker->fresh(), $quote));

        Livewire::actingAs($attacker)
            ->test(ProfileForm::class)
            ->set('phone', $victimMobile)
            ->set('phone_change_password', 'secret123')
            ->call('requestPhoneOtp')
            ->assertHasNoErrors()
            ->assertSet('otpSent', true)
            ->set('phone_otp', '123456')
            ->call('confirmPhoneOtp')
            ->assertHasNoErrors();

        $this->assertSame($victimMobile, $attacker->fresh()->phone);
        $this->assertNotNull(app(AccountService::class)->findQuoteFor($attacker->fresh(), $quote));
    }

    public function test_sa05_revoked_quote_token_is_dead(): void
    {
        $admin = $this->user('sa05-a@example.com');
        $this->attachRole($admin, 'admin');
        $plain = Str::random(48);
        $quote = Quote::create([
            'quote_number' => 'Q-REV2-'.Str::upper(Str::random(4)),
            'channel' => Quote::CHANNEL_PHONE_SUPPORT,
            'software_family' => Quote::FAMILY_SEPIDAR,
            'customer_name' => 'Revokee',
            'customer_phone' => '09126660909',
            'status' => Quote::STATUS_SENT,
            'subtotal' => '5000.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '5000.00',
            'valid_until' => now()->addDays(7)->toDateString(),
            'issued_at' => now(),
            'public_token_hash' => hash('sha256', $plain),
            'created_by' => $admin->id,
        ]);

        $this->get(route('phone-quote.show', ['token' => $plain]))->assertOk();

        app(PhoneQuoteService::class)->revoke($quote, $admin);
        $quote->refresh();
        $this->assertNull($quote->public_token_hash);

        $this->assertNull(app(PhoneQuoteService::class)->findByPlainToken($plain));
        $this->get(route('phone-quote.show', ['token' => $plain]))->assertNotFound();
        $this->get(route('phone-quote.pdf', ['token' => $plain]))->assertNotFound();
    }

    public function test_sa06_gallery_rejects_non_image(): void
    {
        Storage::fake('public');
        $admin = $this->user('sa06-a@example.com');
        $this->attachRole($admin, 'admin');

        Livewire::actingAs($admin)
            ->test(ProductForm::class)
            ->set('name', '????? ???')
            ->set('gallery', [UploadedFile::fake()->create('malware.php', 20, 'application/x-php')])
            ->call('save')
            ->assertHasErrors(['gallery.0']);
    }
}

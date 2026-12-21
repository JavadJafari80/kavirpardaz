<?php

namespace Tests\Feature\Payment;

use App\Models\Payment;
use App\Services\Payment\GatewayAmount;
use App\Services\Payment\Gateways\SandboxGateway;
use App\Services\Payment\Gateways\ZarinPalGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use Packages\Settings\Helpers\SettingsHelper;
use Packages\Store\Models\StoreOrder;
use Packages\Store\Models\StorePayment;
use Tests\TestCase;

class GatewayCurrencyConversionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payment.default_gateway' => 'zarinpal',
            'payment.zarinpal.merchant_id' => '00000000-0000-0000-0000-000000000000',
            'payment.zarinpal.sandbox' => true,
            'payment.zarinpal.currency' => 'IRR',
            'payment.sandbox.secret' => 'currency-conversion-secret',
        ]);
    }

    public function test_software_rial_amount_is_sent_unchanged(): void
    {
        SettingsHelper::set('payment_currency_software', GatewayAmount::RIAL);
        $payment = $this->makeOrderPayment(Order::SOURCE_CHECKOUT, '100000000');

        $this->assertSame(100000000, $this->requestAmount($payment));
        $this->assertSame('100000000.00', (string) $payment->fresh()->order->total_amount);
        $this->assertSame('100000000.00', (string) $payment->fresh()->amount);
        $this->assertSame(100000000, (int) $payment->fresh()->gateway_amount);
    }

    public function test_software_toman_amount_is_multiplied_by_ten(): void
    {
        SettingsHelper::set('payment_currency_software', GatewayAmount::TOMAN);
        $payment = $this->makeOrderPayment(Order::SOURCE_CHECKOUT, '2500000');

        $this->assertSame(25000000, $this->requestAmount($payment));
        $this->assertSame('2500000.00', (string) $payment->fresh()->amount);
    }

    public function test_store_toman_amount_is_multiplied_by_ten(): void
    {
        SettingsHelper::set('payment_currency_store', GatewayAmount::TOMAN);
        $payment = $this->makeStorePayment('2500000');

        $this->assertSame(25000000, $this->requestStoreAmount($payment));
        $this->assertSame('2500000.00', (string) $payment->fresh()->amount);
        $this->assertSame('2500000.00', (string) $payment->order->fresh()->total_amount);
    }

    public function test_store_rial_amount_is_sent_unchanged(): void
    {
        SettingsHelper::set('payment_currency_store', GatewayAmount::RIAL);
        $payment = $this->makeStorePayment('2500000');

        $this->assertSame(2500000, $this->requestStoreAmount($payment));
    }

    public function test_consultation_toman_amount_is_multiplied_by_ten(): void
    {
        SettingsHelper::set('payment_currency_consultation', GatewayAmount::TOMAN);
        $payment = $this->makeOrderPayment(Order::SOURCE_CONSULTATION, '350000');

        $this->assertSame(3500000, $this->requestAmount($payment));
        $this->assertSame('350000.00', (string) $payment->fresh()->order->total_amount);
    }

    public function test_consultation_rial_amount_is_sent_unchanged(): void
    {
        SettingsHelper::set('payment_currency_consultation', GatewayAmount::RIAL);
        $payment = $this->makeOrderPayment(Order::SOURCE_CONSULTATION, '350000');

        $this->assertSame(350000, $this->requestAmount($payment));
    }

    public function test_amount_is_not_converted_twice(): void
    {
        SettingsHelper::set('payment_currency_consultation', GatewayAmount::TOMAN);
        $payment = $this->makeOrderPayment(Order::SOURCE_CONSULTATION, '350000');
        $gateway = app(ZarinPalGateway::class);

        $this->fakeZarinPal();
        $gateway->createPaymentRequest($payment);
        $gateway->createPaymentRequest($payment->fresh());

        $amounts = [];
        Http::assertSent(function ($request) use (&$amounts) {
            $amounts[] = $request['amount'] ?? null;

            return true;
        });

        $this->assertSame([3500000, 3500000], $amounts);
        $this->assertSame(3500000, (int) $payment->fresh()->gateway_amount);
        $this->assertSame('350000.00', (string) $payment->fresh()->amount);
    }

    public function test_callback_verifies_the_stored_rial_amount(): void
    {
        SettingsHelper::set('payment_currency_store', GatewayAmount::TOMAN);
        $payment = $this->makeStorePayment('2500000');
        app(SandboxGateway::class)->createPaymentRequest($payment);

        $verifiedAmount = null;
        Http::fake([
            'sandbox.zarinpal.com/*' => function ($request) use (&$verifiedAmount) {
                $verifiedAmount = $request['amount'] ?? null;

                return Http::response([
                    'data' => [
                        'code' => 100,
                        'message' => 'Verified',
                        'ref_id' => 555,
                        'amount' => $request['amount'],
                    ],
                    'errors' => [],
                ], 200);
            },
        ]);

        $payment->update([
            'gateway' => 'zarinpal',
            'gateway_transaction_id' => 'A0000000000000000000000000000CUR1',
        ]);

        $result = app(ZarinPalGateway::class)->verifyPayment($payment->fresh(), [
            'Status' => 'OK',
            'Authority' => 'A0000000000000000000000000000CUR1',
        ]);

        $this->assertTrue($result->success);
        $this->assertSame(25000000, $verifiedAmount);
        $this->assertSame(25000000, (int) $payment->fresh()->gateway_amount);
    }

    public function test_wrong_bank_amount_is_rejected(): void
    {
        SettingsHelper::set('payment_currency_consultation', GatewayAmount::TOMAN);
        $payment = $this->makeOrderPayment(Order::SOURCE_CONSULTATION, '350000');
        config(['payment.default_gateway' => 'sandbox']);
        app(SandboxGateway::class)->createPaymentRequest($payment);

        $gateway = app(SandboxGateway::class);
        $result = $gateway->verifyPayment($payment->fresh(), [
            'reference' => $payment->transaction_reference,
            'result' => 'success',
            'amount' => 350000,
            'signature' => $gateway->sign($payment->transaction_reference, 'success'),
        ]);

        $this->assertFalse($result->success);
        $this->assertSame(Payment::STATUS_PENDING, $payment->fresh()->status);
        $this->assertSame('350000.00', (string) $payment->fresh()->order->total_amount);
    }

    public function test_currency_setting_change_after_start_does_not_change_callback_amount(): void
    {
        SettingsHelper::set('payment_currency_consultation', GatewayAmount::TOMAN);
        $payment = $this->makeOrderPayment(Order::SOURCE_CONSULTATION, '350000');
        $this->fakeZarinPal();
        app(ZarinPalGateway::class)->createPaymentRequest($payment);

        SettingsHelper::set('payment_currency_consultation', GatewayAmount::RIAL);

        $verifiedAmount = null;
        Http::fake([
            'sandbox.zarinpal.com/*' => function ($request) use (&$verifiedAmount) {
                $verifiedAmount = $request['amount'] ?? null;

                return Http::response([
                    'data' => ['code' => 100, 'message' => 'Verified', 'ref_id' => 777],
                    'errors' => [],
                ], 200);
            },
        ]);

        $result = app(ZarinPalGateway::class)->verifyPayment($payment->fresh(), [
            'Status' => 'OK',
            'Authority' => 'A0000000000000000000000000000TEST1',
        ]);

        $this->assertTrue($result->success);
        $this->assertSame(3500000, $verifiedAmount);
        $this->assertSame(3500000, (int) $payment->fresh()->gateway_amount);
    }

    public function test_duplicate_callback_does_not_pay_twice(): void
    {
        SettingsHelper::set('payment_currency_software', GatewayAmount::RIAL);
        $payment = $this->makeOrderPayment(Order::SOURCE_CHECKOUT, '100000000');
        $payment->order->update([
            'tracking_code' => 'trk-currency-dup',
            'status' => Order::STATUS_PAYMENT_PROCESSING,
        ]);
        $payment->update(['gateway_transaction_id' => 'A0000000000000000000000000000DUP1']);

        Http::fake([
            'sandbox.zarinpal.com/*' => Http::response([
                'data' => ['code' => 100, 'message' => 'Verified', 'ref_id' => 888, 'amount' => 100000000],
                'errors' => [],
            ], 200),
        ]);

        $url = '/payment/return/'.$payment->id.'?Authority=A0000000000000000000000000000DUP1&Status=OK';
        $this->get($url)->assertRedirect();
        $this->get($url)->assertRedirect();

        $order = $payment->order->fresh();
        $this->assertSame(Payment::STATUS_SUCCESS, $payment->fresh()->status);
        $this->assertSame('100000000.00', (string) $order->paid_amount);
        $this->assertSame('100000000.00', (string) $order->total_amount);
        $this->assertSame(1, Payment::query()->where('order_id', $order->id)->where('status', Payment::STATUS_SUCCESS)->count());
    }

    public function test_admin_can_save_section_currency_settings(): void
    {
        $user = $this->makeAdminWithSettingsAccess();

        \Livewire\Livewire::actingAs($user)
            ->test(\App\Livewire\Admin\Settings\SiteSettings::class)
            ->set('site_title', 'عنوان')
            ->set('payment_currency_software', 'IRR')
            ->set('payment_currency_store', 'IRT')
            ->set('payment_currency_consultation', 'IRT')
            ->assertSee('واحد پولی فروش نرم‌افزار')
            ->assertSee('واحد پولی فروشگاه')
            ->assertSee('واحد پولی مشاوره')
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertSame('IRR', SettingsHelper::get('payment_currency_software'));
        $this->assertSame('IRT', SettingsHelper::get('payment_currency_store'));
        $this->assertSame('IRT', SettingsHelper::get('payment_currency_consultation'));
        $this->assertSame('IRR', SettingsHelper::get('payment_zarinpal_currency', 'IRR'));
    }

    private function requestAmount(Payment $payment): int
    {
        $this->fakeZarinPal();
        app(ZarinPalGateway::class)->createPaymentRequest($payment);

        $amount = null;
        Http::assertSent(function ($request) use (&$amount) {
            $amount = $request['amount'] ?? null;

            return ($request['currency'] ?? null) === 'IRR';
        });

        return (int) $amount;
    }

    private function requestStoreAmount(StorePayment $payment): int
    {
        return $this->requestAmountLike($payment);
    }

    private function requestAmountLike(StorePayment $payment): int
    {
        $this->fakeZarinPal();
        app(ZarinPalGateway::class)->createPaymentRequest(
            $payment,
            route('store.payment.return', ['storePayment' => $payment->gatewayReturnKey()])
        );

        $amount = null;
        Http::assertSent(function ($request) use (&$amount) {
            $amount = $request['amount'] ?? null;

            return true;
        });

        return (int) $amount;
    }

    private function fakeZarinPal(): void
    {
        Http::fake([
            'sandbox.zarinpal.com/*' => Http::response([
                'data' => [
                    'code' => 100,
                    'message' => 'Success',
                    'authority' => 'A0000000000000000000000000000TEST1',
                ],
                'errors' => [],
            ], 200),
        ]);
    }

    private function makeOrderPayment(string $source, string $amount): Payment
    {
        $customer = Customer::create([
            'full_name' => 'خریدار ارز',
            'mobile' => '0912'.random_int(1000000, 9999999),
            'type' => 'individual',
            'status' => 'active',
        ]);

        $order = Order::create([
            'order_number' => 'O-CUR-'.uniqid(),
            'tracking_code' => 'trk-'.uniqid(),
            'customer_id' => $customer->id,
            'source' => $source,
            'subtotal' => $amount,
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => $amount,
            'paid_amount' => '0.00',
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => Order::PAYMENT_UNPAID,
            'snapshot' => ['currency' => $source === Order::SOURCE_CHECKOUT ? 'ریال' : 'تومان'],
        ]);

        return Payment::create([
            'transaction_reference' => 'PAY-CUR-'.uniqid(),
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'gateway' => 'zarinpal',
            'amount' => $amount,
            'currency' => $order->getCurrency(),
            'status' => Payment::STATUS_PENDING,
        ]);
    }

    private function makeStorePayment(string $amount): StorePayment
    {
        $order = StoreOrder::create([
            'order_number' => 'S-CUR-'.uniqid(),
            'tracking_code' => 'strk-'.uniqid(),
            'status' => StoreOrder::STATUS_PENDING_PAYMENT,
            'payment_status' => StoreOrder::PAYMENT_UNPAID,
            'subtotal' => $amount,
            'total_amount' => $amount,
            'paid_amount' => '0.00',
            'buyer_name' => 'خریدار فروشگاه',
            'buyer_mobile' => '09123334455',
            'snapshot' => ['currency' => 'تومان'],
        ]);

        return StorePayment::create([
            'transaction_reference' => 'STP-CUR-'.uniqid(),
            'store_order_id' => $order->id,
            'gateway' => 'zarinpal',
            'amount' => $amount,
            'currency' => 'تومان',
            'status' => StorePayment::STATUS_PENDING,
        ]);
    }

    private function makeAdminWithSettingsAccess(): \App\Models\User
    {
        $role = \App\Models\Role::create([
            'role_name' => 'مدیر',
            'role_type' => 'admin',
        ]);

        $section = \App\Models\AdminSection::create([
            'name' => 'سیستم',
            'icon' => 'fas fa-cog',
        ]);

        $subsection = \App\Models\AdminSubsection::create([
            'name' => 'تنظیمات',
            'link' => '/admin/settings',
            'icon' => 'fas fa-cog',
            'section_id' => $section->id,
        ]);

        $subsection->roles()->attach($role->id);

        $user = \App\Models\User::factory()->create();
        $user->roles()->attach($role->id);

        return $user->fresh('roles');
    }
}

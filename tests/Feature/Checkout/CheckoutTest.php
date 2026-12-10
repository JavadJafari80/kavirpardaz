<?php

namespace Tests\Feature\Checkout;

use Packages\Sales\Http\Livewire\Public\CheckoutForm;
use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use App\Models\Payment;
use Packages\Pricing\Models\PricingPlan;
use App\Models\User;
use Packages\Sales\Services\CheckoutService;
use App\Services\Payment\Gateways\SandboxGateway;
use Packages\Catalog\Database\Seeders\CatalogDemoSeeder;
use Packages\Pricing\Database\Seeders\PricingPlanDemoSeeder;
use Packages\Pricing\Database\Seeders\PricingSystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * End-to-end tests of the shared checkout: order creation from every
 * calculator, server-side recalculation, sandbox payments (success, failure,
 * cancel), idempotent callbacks, amount matching, retry flows, ownership and
 * snapshot immutability.
 */
class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private SandboxGateway $sandbox;

    protected function setUp(): void
    {
        parent::setUp();

        // Sepidar plan data (CatalogDemo + PricingPlanDemo) plus the Dasht and
        // Sepidar Cloud structures from the shared pricing seeder.
        $this->seed(CatalogDemoSeeder::class);
        $this->seed(PricingPlanDemoSeeder::class);
        $this->seed(PricingSystemSeeder::class);
        $this->sandbox = new SandboxGateway;
    }

    private function buyer(array $overrides = []): array
    {
        return array_merge([
            'name' => 'علی محمدی',
            'mobile' => '09123456789',
            'type' => 'individual',
            'national_id' => '0013542419',
            'company' => null,
            'company_national_id' => null,
            'address' => 'کرمان، خیابان شهید بهشتی، پلاک ۱۲',
            'postal_code' => '7613654111',
        ], $overrides);
    }

    private function createCheckoutOrder(string $planSlug, array $modules = [], array $options = [], ?int $period = null, array $buyer = []): Order
    {
        return app(CheckoutService::class)->createOrder(
            $planSlug,
            $modules,
            $options,
            $period,
            $this->buyer($buyer),
            null
        );
    }

    private function signedCallbackPayload(Order $order, Payment $payment, string $result): array
    {
        return [
            'reference' => $payment->transaction_reference,
            'result' => $result,
            'signature' => $this->sandbox->sign($payment->transaction_reference, $result),
            'message' => $result === 'failed' ? 'تراکنش توسط بانک تأیید نشد.' : null,
        ];
    }

    private function startPayment(Order $order): Payment
    {
        $this->post(route('payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]))->assertRedirect();

        return $order->payments()->latest('id')->firstOrFail();
    }

    // ------------------------------------------------------------------
    // Order creation from every calculator
    // ------------------------------------------------------------------

    public function test_sepidar_order_is_created_with_server_recalculated_totals(): void
    {
        $plan = PricingPlan::where('slug', 'sepidar-price-calculator')->firstOrFail();
        $accounting = $plan->modules()->where('code', '18_1')->firstOrFail();
        $payroll = $plan->modules()->where('code', '18_5')->firstOrFail();

        $order = $this->createCheckoutOrder($plan->slug, [$accounting->id, $payroll->id]);

        // Accounting 340M + payroll 650M = 990M + 10% tax (99M) = 1,089,000,000.
        $this->assertSame('pending_payment', $order->status);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('990000000.00', $order->subtotal);
        $this->assertSame('99000000.00', $order->tax_amount);
        $this->assertSame('1089000000.00', $order->total_amount);
        $this->assertSame('0.00', $order->paid_amount);
        $this->assertSame('checkout', $order->source);
        $this->assertNotNull($order->tracking_code);
        $this->assertSame('نرم‌افزار حسابداری سپیدار', $order->snapshot['product_name']);
        $this->assertCount(2, $order->items);
        $this->assertSame('09123456789', $order->buyer_mobile);
        $this->assertNotNull($order->customer_id);
    }

    public function test_dasht_order_with_subsystems_and_quantities_is_recalculated(): void
    {
        $plan = PricingPlan::where('slug', 'dasht-pooshak-kaif-kafsh-standard')->firstOrFail();
        $sms = $plan->modules()->where('code', 'sms')->firstOrFail();
        $desk = $plan->options()->where('name', 'افزایش تعداد دفتر حساب فروشگاه')->firstOrFail();

        $order = $this->createCheckoutOrder($plan->slug, [$sms->id], [$desk->id => 1]);

        // Clothing standard 200M + SMS 50M + desk 250M = 500M + 50M tax.
        $this->assertSame('500000000.00', $order->subtotal);
        $this->assertSame('550000000.00', $order->total_amount);
        $this->assertSame('ریال', $order->getCurrency());
        $this->assertSame('دشت پوشاک، کیف و کفش', $order->snapshot['product_name']);
    }

    public function test_cloud_order_with_period_and_users_is_recalculated(): void
    {
        $bundle = PricingPlan::where('slug', 'cloud-custom-bundle')->firstOrFail();
        $usersOption = $bundle->options()->where('type', 'per_user')->firstOrFail();

        // Service path selection + 2 extra users on the 12-month period.
        $modules = [$bundle->modules()->where('code', 'accounting')->first()->id,
            $bundle->modules()->where('code', 'cash')->first()->id,
            $bundle->modules()->where('code', 'service')->first()->id,
            $bundle->modules()->where('code', 'tax')->first()->id];

        $order = $this->createCheckoutOrder($bundle->slug, $modules, [$usersOption->id => 2], 12);

        // (1M + 2M + 2.3M + 1.3M + 2 × 1M users) × 10 billed months = 86M.
        $this->assertSame('86000000.00', $order->total_amount);
        $this->assertSame('تومان', $order->getCurrency());
        $this->assertSame('۱۲ ماهه', $order->snapshot['period']['name']);
        $this->assertSame(10, $order->snapshot['period']['billed_months']);
    }

    public function test_tampered_selections_cannot_change_prices(): void
    {
        $plan = PricingPlan::where('slug', 'dasht-pooshak-kaif-kafsh-standard')->firstOrFail();
        $desk = $plan->options()->where('name', 'افزایش تعداد دفتر حساب فروشگاه')->firstOrFail();

        // 99 units is clamped to the option max (8) by the pricing engine.
        $order = $this->createCheckoutOrder($plan->slug, [], [$desk->id => 99]);

        // Base 200M + 8 × 250M = 2,200M + 10% tax = 2,420M.
        $this->assertSame('2200000000.00', $order->subtotal);
        $this->assertSame('2420000000.00', $order->total_amount);

        // Unknown module ids are ignored entirely.
        $order2 = $this->createCheckoutOrder($plan->slug, [999999, 888888]);
        $this->assertSame('200000000.00', $order2->subtotal);
    }

    public function test_invalid_buyer_input_is_rejected(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $this->createCheckoutOrder('cloud-custom-bundle', [], [], 12, ['name' => 'ع', 'mobile' => '12345']);
    }

    public function test_guest_and_logged_in_orders_link_the_buyer(): void
    {
        $user = User::factory()->create();
        $order = $this->createCheckoutOrder('cloud-custom-bundle', [], [], 6);

        $this->assertNull($order->user_id);

        $loggedInOrder = app(CheckoutService::class)->createOrder(
            'cloud-custom-bundle',
            [],
            [],
            6,
            $this->buyer(['mobile' => '09351112233']),
            $user
        );

        $this->assertSame($user->id, $loggedInOrder->user_id);
    }

    public function test_customer_is_reused_by_mobile_number(): void
    {
        $this->createCheckoutOrder('cloud-custom-bundle', [], [], 6);
        $this->createCheckoutOrder('cloud-custom-bundle', [], [], 6, ['name' => 'علی محمدی دوم']);

        $this->assertSame(1, Customer::count());
    }

    // ------------------------------------------------------------------
    // Sandbox payment flow over HTTP
    // ------------------------------------------------------------------

    public function test_successful_sandbox_payment_marks_order_paid(): void
    {
        $order = $this->createCheckoutOrder('cloud-custom-bundle', [], [], 12);
        $payment = $this->startPayment($order);

        $this->assertSame('payment_processing', $order->fresh()->status);
        $this->assertSame($order->total_amount, $payment->amount);

        $response = $this->post(route('payment.callback'), $this->signedCallbackPayload($order, $payment, 'success'));

        $response->assertRedirect(route('checkout.result', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]));

        $payment->refresh();
        $order->refresh();

        $this->assertSame('success', $payment->status);
        $this->assertNotNull($payment->gateway_transaction_id);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('paid', $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame($order->total_amount, $order->paid_amount);
        $this->assertNotNull($order->paid_at);

        // The result page reads the stored state.
        $this->get(route('checkout.result', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]))
            ->assertOk()
            ->assertSee('پرداخت با موفقیت انجام شد');
    }

    public function test_failed_sandbox_payment_keeps_order_retryable(): void
    {
        $order = $this->createCheckoutOrder('cloud-custom-bundle', [], [], 12);
        $payment = $this->startPayment($order);

        $this->post(route('payment.callback'), $this->signedCallbackPayload($order, $payment, 'failed'))
            ->assertRedirect();

        $payment->refresh();
        $order->refresh();

        $this->assertSame('failed', $payment->status);
        $this->assertSame('failed', $order->payment_status);
        $this->assertSame('pending_payment', $order->status);

        $this->get(route('checkout.result', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]))
            ->assertOk()
            ->assertSee('پرداخت ناموفق بود');
    }

    public function test_cancelled_sandbox_payment_returns_to_unpaid(): void
    {
        $order = $this->createCheckoutOrder('cloud-custom-bundle', [], [], 12);
        $payment = $this->startPayment($order);

        $this->post(route('payment.callback'), $this->signedCallbackPayload($order, $payment, 'cancelled'))
            ->assertRedirect();

        $payment->refresh();
        $order->refresh();

        $this->assertSame('cancelled', $payment->status);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('pending_payment', $order->status);
        $this->assertTrue($order->isPayable());

        $this->get(route('checkout.result', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]))
            ->assertOk()
            ->assertSee('پرداخت لغو شد');
    }

    public function test_callback_with_invalid_signature_is_refused(): void
    {
        $order = $this->createCheckoutOrder('cloud-custom-bundle', [], [], 12);
        $payment = $this->startPayment($order);

        $this->post(route('payment.callback'), [
            'reference' => $payment->transaction_reference,
            'result' => 'success',
            'signature' => 'forged-signature',
        ])->assertRedirect();

        $payment->refresh();
        $order->refresh();

        $this->assertNotSame('success', $payment->status);
        $this->assertNotSame('paid', $order->payment_status);
    }

    public function test_repeated_callback_does_not_duplicate_or_break(): void
    {
        $order = $this->createCheckoutOrder('cloud-custom-bundle', [], [], 12);
        $payment = $this->startPayment($order);

        $payload = $this->signedCallbackPayload($order, $payment, 'success');

        $this->post(route('payment.callback'), $payload)->assertRedirect();
        $this->post(route('payment.callback'), $payload)->assertRedirect();
        $this->post(route('payment.callback'), $payload)->assertRedirect();

        $this->assertSame(1, $order->payments()->where('status', 'success')->count());
        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame($order->total_amount, $order->paid_amount);

        // No new payments are created by callbacks.
        $this->assertSame(1, $order->payments()->count());
    }

    public function test_amount_mismatch_is_never_confirmed(): void
    {
        $order = $this->createCheckoutOrder('cloud-custom-bundle', [], [], 12);
        $payment = $this->startPayment($order);

        // Simulate a gateway/adapter bug that would confirm an amount
        // different from the order total.
        Payment::whereKey($payment->id)->update(['amount' => 1000]);
        $payment->refresh();

        app(\App\Services\PaymentService::class)->confirmPayment(
            $payment,
            '0',
            'FAKE-TXN',
            ['Amount' => 1000]
        );

        $payment->refresh();
        $order->refresh();

        $this->assertSame('failed', $payment->status);
        $this->assertNotSame('paid', $order->payment_status);
    }

    public function test_failed_order_can_be_paid_again_with_a_new_attempt(): void
    {
        $order = $this->createCheckoutOrder('cloud-custom-bundle', [], [], 12);

        $first = $this->startPayment($order);
        $this->post(route('payment.callback'), $this->signedCallbackPayload($order, $first, 'failed'))->assertRedirect();

        // The failed attempt is preserved and a second attempt is created.
        $second = $this->startPayment($order);
        $this->assertNotSame($first->id, $second->id);
        $this->assertSame('failed', $first->fresh()->status);
        $this->assertSame('pending', $second->fresh()->status);
        $this->assertSame(2, $order->payments()->count());

        $this->post(route('payment.callback'), $this->signedCallbackPayload($order, $second, 'success'))->assertRedirect();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(2, $order->payments()->count());
    }

    public function test_paid_order_cannot_be_paid_again(): void
    {
        $order = $this->createCheckoutOrder('cloud-custom-bundle', [], [], 12);
        $payment = $this->startPayment($order);
        $this->post(route('payment.callback'), $this->signedCallbackPayload($order, $payment, 'success'))->assertRedirect();

        $this->post(route('payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]))
            ->assertRedirect(route('checkout.result', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ]));

        $this->assertSame(1, $order->payments()->count());
    }

    public function test_cancelled_order_cannot_start_a_payment(): void
    {
        $order = $this->createCheckoutOrder('cloud-custom-bundle', [], [], 12);
        $order->update(['status' => Order::STATUS_CANCELLED, 'payment_status' => Order::PAYMENT_FAILED]);

        $this->post(route('payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]))
            ->assertRedirect();

        $this->assertSame(0, $order->payments()->count());
    }

    // ------------------------------------------------------------------
    // Access control and guest pages
    // ------------------------------------------------------------------

    public function test_wrong_tracking_code_is_never_accepted(): void
    {
        $order = $this->createCheckoutOrder('cloud-custom-bundle', [], [], 12);

        $this->get(route('checkout.payment', ['orderNumber' => $order->order_number, 'trackingCode' => 'WRONGCODE1']))
            ->assertNotFound();
        $this->get(route('checkout.result', ['orderNumber' => 'O-00000000-XXXXXX', 'trackingCode' => $order->tracking_code]))
            ->assertNotFound();
    }

    public function test_users_only_see_their_own_orders(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        app(CheckoutService::class)->createOrder(
            'cloud-custom-bundle', [], [], 6,
            $this->buyer(['mobile' => '09351112233']),
            $userA
        );

        $this->actingAs($userB)->get(route('account.orders'))
            ->assertOk()
            ->assertSee('هنوز سفارشی ثبت نکرده‌اید');

        $this->actingAs($userA)->get(route('account.orders'))
            ->assertOk()
            ->assertSee($userA->orders()->first()->order_number);
    }

    public function test_account_orders_require_authentication(): void
    {
        $this->get(route('account.orders'))->assertRedirect(route('login'));
    }

    // ------------------------------------------------------------------
    // Snapshot immutability
    // ------------------------------------------------------------------

    public function test_order_snapshot_survives_later_price_changes(): void
    {
        $plan = PricingPlan::where('slug', 'dasht-pooshak-kaif-kafsh-standard')->firstOrFail();
        $order = $this->createCheckoutOrder($plan->slug);

        // The admin later doubles the plan price.
        $plan->update(['base_price' => '400000000.00']);

        $order->refresh();

        $this->assertSame('200000000.00', $order->subtotal);
        $this->assertSame('200000000.00', $order->items()->first()->line_total);
        $this->assertSame('200000000.00', $order->snapshot['totals']['subtotal']);

        // And the receipt still prints the original amounts.
        $this->get(route('checkout.receipt', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]))
            ->assertOk()
            ->assertSee('200,000,000');
    }

    public function test_receipt_and_proforma_render(): void
    {
        $order = $this->createCheckoutOrder('cloud-custom-bundle', [], [], 12);

        $this->get(route('checkout.receipt', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]))
            ->assertOk()
            ->assertSee('پیش‌فاکتور')
            ->assertSee($order->order_number);

        $payment = $this->startPayment($order);
        $this->post(route('payment.callback'), $this->signedCallbackPayload($order, $payment, 'success'))->assertRedirect();

        $this->get(route('checkout.receipt', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]))
            ->assertOk()
            ->assertSee('رسید پرداخت')
            ->assertSee('شماره پیگیری بانکی');
    }

    public function test_sandbox_gateway_page_renders_for_pending_payment(): void
    {
        $order = $this->createCheckoutOrder('cloud-custom-bundle', [], [], 12);
        $payment = $this->startPayment($order);

        $this->get(route('payment.sandbox.form', ['reference' => $payment->transaction_reference]))
            ->assertOk()
            ->assertSee('درگاه پرداخت آزمایشی')
            ->assertSee($payment->transaction_reference);
    }

    public function test_paid_order_payment_page_redirects_to_result(): void
    {
        $order = $this->createCheckoutOrder('cloud-custom-bundle', [], [], 12);
        $payment = $this->startPayment($order);
        $this->post(route('payment.callback'), $this->signedCallbackPayload($order, $payment, 'success'))->assertRedirect();

        $this->get(route('checkout.payment', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]))
            ->assertRedirect(route('checkout.result', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]));
    }

    // ------------------------------------------------------------------
    // Livewire checkout component
    // ------------------------------------------------------------------

    public function test_checkout_form_recalculates_and_creates_order(): void
    {
        $bundle = PricingPlan::where('slug', 'cloud-custom-bundle')->firstOrFail();
        $accounting = $bundle->modules()->where('code', 'accounting')->firstOrFail();
        $cash = $bundle->modules()->where('code', 'cash')->firstOrFail();

        Livewire::withQueryParams([
            'plan' => 'cloud-custom-bundle',
            'modules' => [$accounting->id, $cash->id],
            'period' => 12,
        ])->test(CheckoutForm::class)
            ->assertOk()
            ->set('buyerName', 'علی محمدی')
            ->set('buyerMobile', '09123456789')
            ->set('customerType', 'individual')
            ->set('buyerNationalId', '0013542419')
            ->set('buyerAddress', 'کرمان، خیابان شهید بهشتی، پلاک ۱۲')
            ->set('buyerPostalCode', '7613654111')
            ->call('goToReview')
            ->assertSet('step', 'review')
            ->call('confirmOrder')
            ->assertRedirect();

        $order = Order::latest('id')->first();
        $this->assertNotNull($order);
        // (1M + 2M) × 10 billed months — cloud plans carry no tax.
        $this->assertSame('30000000.00', $order->total_amount);
        $this->assertSame('30000000.00', $order->subtotal);
        $this->assertSame('individual', $order->buyer_type);
        $this->assertSame('0013542419', $order->buyer_national_id);
        $this->assertNull($order->buyer_company_national_id);
        $this->assertSame('7613654111', $order->buyer_postal_code);
    }

    public function test_checkout_form_rejects_invalid_plan(): void
    {
        Livewire::withQueryParams(['plan' => 'not-a-plan'])
            ->test(CheckoutForm::class)
            ->assertOk()
            ->assertSee('معتبر یا فعال نیست');
    }

    public function test_checkout_form_validates_buyer_fields(): void
    {
        Livewire::withQueryParams(['plan' => 'cloud-custom-bundle'])
            ->test(CheckoutForm::class)
            ->set('buyerName', 'ع')
            ->set('buyerMobile', 'abc')
            ->call('goToReview')
            ->assertHasErrors(['buyerName', 'buyerMobile', 'buyerAddress', 'buyerPostalCode']);
    }

    public function test_checkout_form_rejects_invalid_national_id_and_postal_code(): void
    {
        Livewire::withQueryParams(['plan' => 'cloud-custom-bundle'])
            ->test(CheckoutForm::class)
            ->set('buyerName', 'علی محمدی')
            ->set('buyerMobile', '09123456789')
            ->set('customerType', 'individual')
            ->set('buyerNationalId', '1234567890')
            ->set('buyerAddress', 'کرمان، خیابان آزادی، پلاک ۱۰')
            ->set('buyerPostalCode', '12345')
            ->call('goToReview')
            ->assertHasErrors(['buyerNationalId', 'buyerPostalCode']);
    }

    public function test_checkout_form_company_flow_and_type_switch_clears_opposite_fields(): void
    {
        Livewire::withQueryParams(['plan' => 'cloud-custom-bundle'])
            ->test(CheckoutForm::class)
            ->set('buyerName', 'علی محمدی')
            ->set('buyerMobile', '09123456789')
            ->set('customerType', 'individual')
            ->set('buyerNationalId', '0013542419')
            ->set('customerType', 'company')
            ->assertSet('buyerNationalId', '')
            ->set('buyerCompany', 'شرکت نمونه کویر')
            ->set('buyerCompanyNationalId', '10100302783')
            ->set('buyerAddress', 'تهران، خیابان ولیعصر، پلاک ۲۰')
            ->set('buyerPostalCode', '1515653111')
            ->call('goToReview')
            ->assertSet('step', 'review')
            ->assertSee('شرکت نمونه کویر')
            ->call('confirmOrder')
            ->assertRedirect();

        $order = Order::latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame('company', $order->buyer_type);
        $this->assertSame('شرکت نمونه کویر', $order->buyer_company);
        $this->assertSame('10100302783', $order->buyer_company_national_id);
        $this->assertNull($order->buyer_national_id);
    }
}

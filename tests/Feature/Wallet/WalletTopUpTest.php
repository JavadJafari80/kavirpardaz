<?php

namespace Tests\Feature\Wallet;

use App\Jobs\SendSmsPatternJob;
use Packages\Sales\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\PaymentService;
use App\Services\Wallet\WalletService;
use App\Services\Wallet\WalletTopUpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class WalletTopUpTest extends TestCase
{
    use RefreshDatabase;

    public function test_top_up_order_and_callback_credits_once(): void
    {
        Queue::fake();
        $user = User::factory()->create(['phone' => '09120001122']);

        $order = app(WalletTopUpService::class)->createTopUpOrder($user, '75000');
        $this->assertSame(Order::SOURCE_WALLET_TOPUP, $order->source);
        $this->assertSame('75000.00', (string) $order->total_amount);

        $payment = Payment::create([
            'transaction_reference' => 'PAY-W-TOPUP-1',
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'gateway' => 'log',
            'amount' => $order->total_amount,
            'currency' => 'IRR',
            'status' => Payment::STATUS_PENDING,
        ]);

        app(PaymentService::class)->confirmPayment($payment);
        app(PaymentService::class)->confirmPayment($payment->fresh());

        $this->assertSame('75000.00', app(WalletService::class)->availableBalance($user));
        $this->assertSame(1, WalletTransaction::query()->where('type', WalletTransaction::TYPE_DEPOSIT)->count());
        Queue::assertPushed(SendSmsPatternJob::class);
    }

    public function test_wallet_charge_page_creates_order_and_redirects(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(\Packages\Account\Http\Livewire\WalletCharge::class)
            ->set('amount', '50000')
            ->call('charge')
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'source' => Order::SOURCE_WALLET_TOPUP,
            'total_amount' => '50000.00',
        ]);
    }

    public function test_browser_return_alone_does_not_credit(): void
    {
        $user = User::factory()->create();
        $order = app(WalletTopUpService::class)->createTopUpOrder($user, '40000');

        $this->actingAs($user)
            ->get(route('checkout.result', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ]))
            ->assertOk();

        $this->assertSame('0.00', app(WalletService::class)->availableBalance($user));
    }
}

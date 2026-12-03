<?php

namespace Tests\Feature\Wallet;

use Packages\Consultation\Models\ConsultationMeetingType;
use Packages\Consultation\Models\ConsultationReservation;
use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;
use Packages\Consultation\Services\ConsultationReservationService;
use App\Services\Wallet\ConsultationWalletRefundService;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ConsultationWalletRefundTest extends TestCase
{
    use RefreshDatabase;

    private function makePaidReservation(User $user, int $hoursUntilStart): ConsultationReservation
    {
        $customer = Customer::create([
            'full_name' => $user->name,
            'mobile' => $user->phone,
            'type' => 'individual',
            'status' => 'active',
        ]);
        $type = ConsultationMeetingType::create(['key' => 'phone-'.uniqid(), 'title' => 'تلفنی', 'is_active' => true]);

        $order = Order::create([
            'order_number' => 'O-CR-'.uniqid(),
            'tracking_code' => strtoupper(substr(md5(uniqid('', true)), 0, 12)),
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'source' => Order::SOURCE_CONSULTATION,
            'status' => Order::STATUS_PAID,
            'payment_status' => Order::PAYMENT_PAID,
            'fulfillment_status' => Order::FULFILLMENT_PENDING,
            'subtotal' => '250000.00',
            'total_amount' => '250000.00',
            'paid_amount' => '250000.00',
            'paid_at' => now(),
            'buyer_mobile' => $user->phone,
        ]);

        Payment::create([
            'transaction_reference' => 'PAY-CR-'.uniqid(),
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'gateway' => 'log',
            'amount' => '250000.00',
            'currency' => 'IRR',
            'status' => Payment::STATUS_SUCCESS,
            'paid_at' => now(),
        ]);

        $starts = now()->addHours($hoursUntilStart);

        return ConsultationReservation::create([
            'reservation_number' => 'CR-W-'.uniqid(),
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'order_id' => $order->id,
            'first_name' => $user->name,
            'last_name' => $user->last_name ?? 'تست',
            'mobile' => $user->phone,
            'meeting_type_id' => $type->id,
            'duration_minutes' => 30,
            'starts_at' => $starts,
            'ends_at' => $starts->copy()->addMinutes(30),
            'amount_total' => 250000,
            'status' => ConsultationReservation::STATUS_CONFIRMED,
            'paid_at' => now(),
        ]);
    }

    public function test_cancel_12h_before_credits_wallet_once(): void
    {
        Queue::fake();
        $user = User::factory()->create(['phone' => '09127778899']);
        $reservation = $this->makePaidReservation($user, 24);

        app(ConsultationReservationService::class)->transition(
            $reservation,
            ConsultationReservation::STATUS_CANCELLED,
            $user,
            'لغو تست'
        );

        $this->assertSame('250000.00', app(WalletService::class)->availableBalance($user));
        $this->assertSame(1, WalletTransaction::query()->where('type', WalletTransaction::TYPE_CONSULTATION_REFUND)->count());
        $this->assertSame(ConsultationReservation::STATUS_REFUNDED, $reservation->fresh()->status);

        // second call must be idempotent
        app(ConsultationWalletRefundService::class)->refundIfEligible($reservation->fresh(), $user);
        $this->assertSame(1, WalletTransaction::query()->where('type', WalletTransaction::TYPE_CONSULTATION_REFUND)->count());
        $this->assertSame('250000.00', app(WalletService::class)->availableBalance($user));
    }

    public function test_cancel_inside_12h_window_no_credit(): void
    {
        $user = User::factory()->create(['phone' => '09127778800']);
        $reservation = $this->makePaidReservation($user, 6);

        app(ConsultationReservationService::class)->transition(
            $reservation,
            ConsultationReservation::STATUS_CANCELLED,
            $user,
            'لغو دیرهنگام'
        );

        $this->assertSame('0.00', app(WalletService::class)->availableBalance($user));
        $this->assertSame(ConsultationReservation::STATUS_CANCELLED, $reservation->fresh()->status);
        $this->assertSame(0, WalletTransaction::query()->count());
    }
}

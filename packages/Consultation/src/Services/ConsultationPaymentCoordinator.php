<?php

namespace Packages\Consultation\Services;

use Packages\Consultation\Models\ConsultationReservation;
use Packages\Sales\Models\Order;
use App\Models\Payment;
use App\Services\Payment\GatewayManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * اتصال رزرو مشاوره به زیرساخت پرداخت موجود (Orders/Payments/GatewayManager).
 * سفارش به‌صورت idempotent ساخته می‌شود و مببلغ همیشه از snapshot رزرو
 * سمت سرور می‌آید — نه از مرورگر.
 */
class ConsultationPaymentCoordinator
{
    public function __construct(private GatewayManager $gateways) {}

    /**
     * سفارش پرداخت رزرو را ایجاد می‌کند (اگر وجود نداشته باشد) — idempotent
     */
    public function ensureOrder(ConsultationReservation $reservation): Order
    {
        if ($reservation->order_id && $reservation->order) {
            return $reservation->order;
        }

        $order = DB::transaction(function () use ($reservation) {
            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'tracking_code' => strtoupper(\Illuminate\Support\Str::random(12)),
                'customer_id' => $reservation->customer_id,
                'source' => Order::SOURCE_CONSULTATION,
                'status' => Order::STATUS_PENDING_PAYMENT,
                'payment_status' => Order::PAYMENT_UNPAID,
                'fulfillment_status' => 'pending',
                'subtotal' => (string) $reservation->amount_total,
                'discount_amount' => (string) $reservation->amount_discount,
                'total_amount' => (string) $reservation->amount_total,
                'paid_amount' => '0.00',
                'buyer_name' => $reservation->fullName(),
                'buyer_mobile' => $reservation->mobile,
                'buyer_company' => $reservation->company_name,
                'snapshot' => [
                    'kind' => 'consultation',
                    'reservation_number' => $reservation->reservation_number,
                    'session' => $reservation->starts_at->format('Y-m-d H:i'),
                    'duration_minutes' => $reservation->duration_minutes,
                    'topics' => $reservation->topics()->pluck('title_snapshot')->all(),
                    'currency' => 'تومان',
                ],
                'internal_notes' => 'سفارش جلسه مشاوره — رزرو '.$reservation->reservation_number,
            ]);

            $order->items()->create([
                'product_name_snapshot' => 'جلسه مشاوره تخصصی',
                'sku_snapshot' => 'CONSULTATION',
                'quantity' => 1,
                'unit_price' => $reservation->amount_total,
                'discount_amount' => 0,
                'line_total' => $reservation->amount_total,
            ]);

            $reservation->update(['order_id' => $order->id]);

            return $order;
        });

        return $order;
    }

    /**
     * شروع فرایند پرداخت — پاسخ: redirect به درگاه یا فرم POST درگاه.
     * منطق مشابه PaymentController@initiate؛ جدای از آن تا جریان checkout دست‌نخورده بماند.
     */
    public function startPayment(ConsultationReservation $reservation)
    {
        if ($reservation->status !== ConsultationReservation::STATUS_PENDING_PAYMENT) {
            return null;
        }

        if ($reservation->isPaymentExpired()) {
            return null;
        }

        $order = $this->ensureOrder($reservation);

        if (! $order->isPayable()) {
            return null;
        }

        $gatewayName = \App\Services\Payment\PaymentSettings::activeGateway();
        $reference = app(\App\Services\PaymentService::class)->generateReference();

        $payment = DB::transaction(function () use ($order, $gatewayName, $reference) {
            $payment = Payment::create([
                'transaction_reference' => $reference,
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'gateway' => $gatewayName,
                'amount' => $order->total_amount,
                'currency' => $order->getCurrency(),
                'status' => Payment::STATUS_PENDING,
            ]);

            if ($order->canTransitionTo(Order::STATUS_PAYMENT_PROCESSING)) {
                $order->update([
                    'status' => Order::STATUS_PAYMENT_PROCESSING,
                    'payment_status' => Order::PAYMENT_UNPAID,
                ]);
            }

            return $payment;
        });

        try {
            $handoff = $this->gateways->forPayment($payment)->createPaymentRequest($payment);
        } catch (\Throwable $e) {
            Log::error('consultation gateway payment request failed', [
                'reservation' => $reservation->reservation_number,
                'payment' => $payment->transaction_reference,
                'error' => $e->getMessage(),
            ]);
            app(\App\Services\PaymentService::class)->failPayment($payment, 'خطا در ارتباط با درگاه پرداخت.');

            return null;
        }

        if (($handoff['method'] ?? 'GET') === 'POST' && ($handoff['fields'] ?? []) !== []) {
            return response()->view('public.gateway-redirect', [
                'redirectUrl' => $handoff['redirect_url'],
                'fields' => $handoff['fields'],
            ]);
        }

        return redirect()->away($handoff['redirect_url']);
    }

    private function generateOrderNumber(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $number = 'O-'.now()->format('Ymd').'-'.strtoupper(\App\Helpers\GeneralHelper::generateRandomCode(6, 'alphanumeric'));

            if (! Order::query()->where('order_number', $number)->exists()) {
                return $number;
            }
        }

        throw new \RuntimeException('امکان تولید شماره سفارش یکتا نبود.');
    }
}

<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreOrder;
use Packages\Store\Models\StorePayment;
use App\Services\Payment\PaymentSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StorePaymentService
{
    public function __construct(private StoreInventoryCoordinator $inventory) {}

    public function generateReference(): string
    {
        $prefix = (string) config('store.payment_reference_prefix', 'STP-');

        return $prefix.now()->format('YmdHis').'-'.strtoupper(Str::random(8));
    }

    /**
     * Authoritative confirmation. Idempotent under row lock: repeated success
     * callbacks change nothing. Amount always compared to the order row.
     */
    public function confirmPayment(
        StorePayment $payment,
        ?string $gatewayResponseCode = null,
        ?string $gatewayTransactionId = null,
        ?array $verifyResponse = null
    ): void {
        DB::transaction(function () use ($payment, $gatewayResponseCode, $gatewayTransactionId, $verifyResponse): void {
            /** @var StorePayment $locked */
            $locked = StorePayment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === StorePayment::STATUS_SUCCESS) {
                return;
            }

            $order = $locked->store_order_id
                ? StoreOrder::query()->whereKey($locked->store_order_id)->lockForUpdate()->first()
                : null;

            if ($order && bccomp((string) $locked->amount, (string) $order->total_amount, 2) !== 0) {
                Log::error('store payment amount mismatch — refusing confirmation', [
                    'payment' => $locked->transaction_reference,
                    'payment_amount' => (string) $locked->amount,
                    'order_total' => (string) $order->total_amount,
                ]);

                $this->markFailedLocked($locked, $order, 'مبلغ تراکنش با مبلغ سفارش مطابقت ندارد.');

                return;
            }

            if ($order && ! $order->isPayable() && $order->payment_status !== StoreOrder::PAYMENT_PAID) {
                Log::warning('store confirm refused: order not payable', [
                    'payment' => $locked->transaction_reference,
                    'order' => $order->order_number,
                    'status' => $order->status,
                ]);

                $this->markFailedLocked($locked, $order, 'سفارش قابل تأیید پرداخت نیست.');

                return;
            }

            $locked->update([
                'status' => StorePayment::STATUS_SUCCESS,
                'gateway_response_code' => $gatewayResponseCode,
                'gateway_transaction_id' => $gatewayTransactionId,
                'verify_response' => $verifyResponse,
                'paid_at' => now(),
            ]);

            if ($order) {
                $wasUnpaid = $order->payment_status !== StoreOrder::PAYMENT_PAID;
                $order->update([
                    'paid_amount' => $locked->amount,
                    'payment_status' => StoreOrder::PAYMENT_PAID,
                    'paid_at' => now(),
                ]);
                if ($order->canTransitionTo(StoreOrder::STATUS_PAID)) {
                    $order->update(['status' => StoreOrder::STATUS_PAID]);
                }

                if ($wasUnpaid) {
                    $this->inventory->onOrderPaid($order->fresh());
                }
            }
        });
    }

    public function failPayment(StorePayment $payment, ?string $reason = null): void
    {
        DB::transaction(function () use ($payment, $reason): void {
            /** @var StorePayment $locked */
            $locked = StorePayment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === StorePayment::STATUS_SUCCESS) {
                return;
            }

            $order = $locked->store_order_id
                ? StoreOrder::query()->whereKey($locked->store_order_id)->lockForUpdate()->first()
                : null;

            $this->markFailedLocked($locked, $order, $reason);
        });
    }

    public function cancelPayment(StorePayment $payment, ?string $reason = null): void
    {
        DB::transaction(function () use ($payment, $reason): void {
            /** @var StorePayment $locked */
            $locked = StorePayment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === StorePayment::STATUS_SUCCESS) {
                return;
            }

            $locked->update([
                'status' => StorePayment::STATUS_CANCELLED,
                'gateway_response' => $reason,
            ]);

            $order = $locked->store_order_id
                ? StoreOrder::query()->whereKey($locked->store_order_id)->lockForUpdate()->first()
                : null;

            if ($order && $order->payment_status !== StoreOrder::PAYMENT_PAID) {
                $order->update(['payment_status' => StoreOrder::PAYMENT_UNPAID]);
                if ($order->status === StoreOrder::STATUS_PAYMENT_PROCESSING
                    && $order->canTransitionTo(StoreOrder::STATUS_PENDING_PAYMENT)) {
                    $order->update(['status' => StoreOrder::STATUS_PENDING_PAYMENT]);
                }
            }
        });
    }

    /**
     * Start or resume a pending payment. Amount is taken only from the order row.
     * Concurrent callers serialize on the order lock and reuse a matching pending row.
     */
    public function initiate(StoreOrder $order, StoreStockReservationService $reservations): StorePayment
    {
        return DB::transaction(function () use ($order, $reservations) {
            /** @var StoreOrder $lockedOrder */
            $lockedOrder = StoreOrder::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedOrder->isPayable()) {
                throw ValidationException::withMessages([
                    'payment' => 'این سفارش قابل پرداخت نیست.',
                ]);
            }

            $gatewayName = PaymentSettings::activeGateway();

            $existing = StorePayment::query()
                ->where('store_order_id', $lockedOrder->id)
                ->where('status', StorePayment::STATUS_PENDING)
                ->where('gateway', $gatewayName)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($existing && bccomp((string) $existing->amount, (string) $lockedOrder->total_amount, 2) === 0) {
                if ($lockedOrder->canTransitionTo(StoreOrder::STATUS_PAYMENT_PROCESSING)) {
                    $lockedOrder->update([
                        'status' => StoreOrder::STATUS_PAYMENT_PROCESSING,
                        'payment_status' => StoreOrder::PAYMENT_UNPAID,
                    ]);
                }

                $reservations->syncReservationsForUnpaidOrder($lockedOrder->fresh());

                return $existing;
            }

            if ($existing) {
                // Stale pending with mismatched amount — abandon before creating a fresh row.
                $existing->update([
                    'status' => StorePayment::STATUS_CANCELLED,
                    'gateway_response' => 'مبلغ سفارش تغییر کرده؛ پرداخت قبلی باطل شد.',
                ]);
            }

            $payment = StorePayment::create([
                'transaction_reference' => $this->generateReference(),
                'store_order_id' => $lockedOrder->id,
                'store_customer_id' => $lockedOrder->store_customer_id,
                'gateway' => $gatewayName,
                'amount' => $lockedOrder->total_amount,
                'currency' => $lockedOrder->getCurrency(),
                'status' => StorePayment::STATUS_PENDING,
            ]);

            if ($lockedOrder->canTransitionTo(StoreOrder::STATUS_PAYMENT_PROCESSING)) {
                $lockedOrder->update([
                    'status' => StoreOrder::STATUS_PAYMENT_PROCESSING,
                    'payment_status' => StoreOrder::PAYMENT_UNPAID,
                ]);
            }

            $reservations->syncReservationsForUnpaidOrder($lockedOrder->fresh());

            return $payment;
        });
    }

    private function markFailedLocked(StorePayment $locked, ?StoreOrder $order, ?string $reason): void
    {
        $locked->update([
            'status' => StorePayment::STATUS_FAILED,
            'gateway_response' => $reason,
        ]);

        if ($order && $order->payment_status !== StoreOrder::PAYMENT_PAID) {
            $order->update(['payment_status' => StoreOrder::PAYMENT_FAILED]);
            if ($order->status === StoreOrder::STATUS_PAYMENT_PROCESSING
                && $order->canTransitionTo(StoreOrder::STATUS_PENDING_PAYMENT)) {
                $order->update(['status' => StoreOrder::STATUS_PENDING_PAYMENT]);
            }
        }
    }
}

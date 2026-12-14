<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreOrder;
use Packages\Store\Models\StoreOrderStatusHistory;
use Packages\Store\Models\StorePayment;
use App\Services\Payment\PaymentSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StorePaymentService
{
    public function __construct(
        private StoreInventoryCoordinator $inventory,
        private StoreStockReservationService $reservations,
        private StoreOrderPriceService $prices,
    ) {}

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

            if (! $order) {
                $this->markPaymentSucceeded($locked, $gatewayResponseCode, $gatewayTransactionId, $verifyResponse);

                return;
            }

            if (in_array($order->status, [StoreOrder::STATUS_CANCELLED, StoreOrder::STATUS_REFUNDED], true)) {
                $this->markPaymentSucceeded($locked, $gatewayResponseCode, $gatewayTransactionId, $verifyResponse);
                $order->update([
                    'paid_amount' => $locked->amount,
                    'payment_status' => StoreOrder::PAYMENT_PAID,
                    'paid_at' => now(),
                ]);

                return;
            }

            if ($order->status === StoreOrder::STATUS_EXPIRED) {
                $this->flagStockConflict(
                    $locked,
                    $order,
                    ['این سفارش پیش‌تر منقضی شده بود. پرداخت بانکی ثبت شد و برای رسیدگی نگه داشته می‌شود.'],
                    $gatewayResponseCode,
                    $gatewayTransactionId,
                    $verifyResponse
                );

                return;
            }

            $issues = $this->reservations->stockIssues($order);

            if ($issues !== []) {
                $this->flagStockConflict($locked, $order, array_column($issues, 'message'), $gatewayResponseCode, $gatewayTransactionId, $verifyResponse);

                return;
            }

            $committed = $this->reservations->commitForOrder($order);
            if (! $committed) {
                $this->flagStockConflict(
                    $locked,
                    $order->fresh(),
                    ['موجودی در لحظه تأیید پرداخت کافی نبود. پرداخت ثبت شد و هیچ موجودی‌ای کسر نشد.'],
                    $gatewayResponseCode,
                    $gatewayTransactionId,
                    $verifyResponse
                );

                return;
            }

            $this->markPaymentSucceeded($locked, $gatewayResponseCode, $gatewayTransactionId, $verifyResponse);
            $from = $order->status;
            $order->update([
                'paid_amount' => $locked->amount,
                'payment_status' => StoreOrder::PAYMENT_PAID,
                'paid_at' => now(),
            ]);
            if ($order->canTransitionTo(StoreOrder::STATUS_PAID)) {
                $order->update(['status' => StoreOrder::STATUS_PAID]);
                $this->rememberStatus($order, $from, StoreOrder::STATUS_PAID, 'پرداخت تأیید شد و موجودی کسر شد.');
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
     * A catalog price change is saved first and does not open the gateway until
     * the same order is confirmed with the server-issued review token.
     */
    public function initiate(StoreOrder $order, StoreStockReservationService $reservations, ?string $priceAck = null): StorePayment
    {
        $outcome = DB::transaction(function () use ($order, $reservations, $priceAck) {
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

            $issues = $this->reservations->stockIssues($lockedOrder);
            if ($issues !== []) {
                throw ValidationException::withMessages([
                    'stock' => array_column($issues, 'message'),
                ]);
            }

            $quote = $this->prices->quote($lockedOrder);
            if ($quote['needs_update']) {
                $this->prices->persist($lockedOrder, $quote, true);
                $this->abandonPendingPayments($lockedOrder);

                return null;
            }

            $review = $lockedOrder->pendingPriceReview();
            if ($review !== null) {
                $token = (string) ($review['token'] ?? '');
                if (! $this->reviewTokenMatches($priceAck, $token)) {
                    return null;
                }

                $this->prices->acceptReview($lockedOrder);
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

        if (! $outcome instanceof StorePayment) {
            throw ValidationException::withMessages([
                'price' => StoreOrderPriceService::PRICE_CHANGED_MESSAGE,
            ]);
        }

        return $outcome;
    }

    private function abandonPendingPayments(StoreOrder $order): void
    {
        StorePayment::query()
            ->where('store_order_id', $order->id)
            ->where('status', StorePayment::STATUS_PENDING)
            ->update([
                'status' => StorePayment::STATUS_CANCELLED,
                'gateway_response' => 'مبلغ سفارش تغییر کرده؛ پرداخت قبلی باطل شد.',
            ]);
    }

    private function reviewTokenMatches(?string $given, string $expected): bool
    {
        if ($given === null || $expected === '' || strlen($given) !== strlen($expected)) {
            return false;
        }

        return hash_equals($expected, $given);
    }

    private function markPaymentSucceeded(
        StorePayment $locked,
        ?string $gatewayResponseCode,
        ?string $gatewayTransactionId,
        ?array $verifyResponse
    ): void {
        $locked->update([
            'status' => StorePayment::STATUS_SUCCESS,
            'gateway_response_code' => $gatewayResponseCode,
            'gateway_transaction_id' => $gatewayTransactionId,
            'verify_response' => $verifyResponse,
            'paid_at' => $locked->paid_at ?? now(),
        ]);
    }

    /**
     * @param  list<string>  $reasons
     */
    private function flagStockConflict(
        StorePayment $locked,
        StoreOrder $order,
        array $reasons,
        ?string $gatewayResponseCode,
        ?string $gatewayTransactionId,
        ?array $verifyResponse
    ): void {
        if ($order->payment_status !== StoreOrder::PAYMENT_PAID) {
            $this->reservations->releaseActiveForOrder($order);
        }

        $snapshot = $order->snapshot ?? [];
        $snapshot['fulfillment_issue'] = [
            'reasons' => array_values($reasons),
            'at' => now()->toIso8601String(),
        ];
        $from = $order->status;

        $this->markPaymentSucceeded($locked, $gatewayResponseCode, $gatewayTransactionId, $verifyResponse);
        $order->update([
            'paid_amount' => $locked->amount,
            'payment_status' => StoreOrder::PAYMENT_PAID,
            'paid_at' => now(),
            'status' => StoreOrder::STATUS_STOCK_CONFLICT,
            'inventory_commit_status' => StoreOrder::INVENTORY_SHORTAGE,
            'snapshot' => $snapshot,
        ]);
        $this->rememberStatus($order, $from, StoreOrder::STATUS_STOCK_CONFLICT, implode(' ', $reasons));

        try {
            $this->inventory->notifyConflict($order, implode(' ', $reasons));
        } catch (\Throwable $e) {
            Log::error('store stock conflict notify failed', [
                'order' => $order->order_number,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function rememberStatus(StoreOrder $order, ?string $from, string $to, string $note): void
    {
        if ($from === $to) {
            return;
        }

        StoreOrderStatusHistory::create([
            'store_order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
        ]);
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

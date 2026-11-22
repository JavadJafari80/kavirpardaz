<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use App\Models\UserNotification;
use App\Notifications\PaymentConfirmedNotification;
use App\Notifications\PaymentFailedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentService
{
    public function initiate(int $orderId, string $amount, ?string $identity = null, string $gateway = 'sadad'): array
    {
        return [
            'transaction_reference' => $this->generateReference(),
            'gateway' => $gateway,
            'amount' => $amount,
            'order_id' => $orderId,
            'identity' => $identity,
            'status' => Payment::STATUS_PENDING,
        ];
    }

    public function generateReference(): string
    {
        return 'PAY-'.now()->format('YmdHis').'-'.strtoupper(Str::random(8));
    }

    public function handleCallback(array $data, string $signature): Payment
    {
        $reference = $data['Order_Id'] ?? $data['reference'] ?? $data['transaction_reference'] ?? null;
        $payment = Payment::where('transaction_reference', $reference)->first();

        if (! $payment) {
            throw new \RuntimeException('Payment record not found for reference: '.$reference);
        }

        if ($payment->callback_signature === $signature && $payment->status === Payment::STATUS_SUCCESS) {
            return $payment;
        }

        $payment->update([
            'callback_signature' => $signature,
            'gateway_response' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'gateway_response_code' => $data['ResCode'] ?? null,
        ]);

        return $payment;
    }

    /**
     * Authoritative confirmation. Idempotent: a repeated call on an already
     * successful payment changes nothing. The order total is re-checked so a
     * mismatched gateway amount can never mark an order paid.
     */
    public function confirmPayment(Payment $payment, ?string $gatewayResponseCode = null, ?string $gatewayTransactionId = null, ?array $verifyResponse = null): void
    {
        if ($payment->status === Payment::STATUS_SUCCESS) {
            return;
        }

        $order = $payment->order;

        if ($order && bccomp((string) $payment->amount, (string) $order->total_amount, 2) !== 0) {
            Log::error('payment amount mismatch — refusing confirmation', [
                'payment' => $payment->transaction_reference,
                'payment_amount' => (string) $payment->amount,
                'order_total' => (string) $order->total_amount,
            ]);

            $this->failPayment($payment, 'مبلغ تراکنش با مبلغ سفارش مطابقت ندارد.');

            return;
        }

        $payment->update([
            'status' => Payment::STATUS_SUCCESS,
            'gateway_response_code' => $gatewayResponseCode,
            'gateway_transaction_id' => $gatewayTransactionId,
            'verify_response' => $verifyResponse,
            'paid_at' => now(),
        ]);

        if ($order) {
            $order->update([
                'paid_amount' => $payment->amount,
                'payment_status' => \App\Models\Order::PAYMENT_PAID,
                'paid_at' => now(),
            ]);
            if ($order->canTransitionTo(\App\Models\Order::STATUS_PAID)) {
                $order->update(['status' => \App\Models\Order::STATUS_PAID]);
            }

            try {
                app(\App\Services\PhoneQuotes\PhoneQuoteService::class)->markPaidFromOrder($order->fresh());
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $this->notifyAdminsAfterCommit(
            'payment_confirmed',
            PaymentConfirmedNotification::class,
            $order,
            'پرداخت تایید شد: '.($order?->order_number ?? $payment->transaction_reference),
            'مبلغ '.$payment->amount.' برای سفارش '.($order?->order_number ?? '-').' پرداخت شد.'
        );
    }

    public function failPayment(Payment $payment, ?string $reason = null): void
    {
        if ($payment->status === Payment::STATUS_SUCCESS) {
            return;
        }

        $payment->update([
            'status' => Payment::STATUS_FAILED,
            'gateway_response' => $reason,
        ]);

        $order = $payment->order;
        if ($order) {
            $order->update(['payment_status' => \App\Models\Order::PAYMENT_FAILED]);

            // A failed attempt returns the order to awaiting-payment so the
            // customer can start a new attempt.
            if ($order->status === \App\Models\Order::STATUS_PAYMENT_PROCESSING
                && $order->canTransitionTo(\App\Models\Order::STATUS_PENDING_PAYMENT)) {
                $order->update(['status' => \App\Models\Order::STATUS_PENDING_PAYMENT]);
            }
        }

        $this->notifyAdminsAfterCommit(
            'payment_failed',
            PaymentFailedNotification::class,
            $order,
            'پرداخت ناموفق: '.($order?->order_number ?? $payment->transaction_reference),
            'پرداخت سفارش '.($order?->order_number ?? '-').' ناموفق بود.'.($reason ? ' علت: '.$reason : '')
        );
    }

    /**
     * Marks a payment cancelled (user backed out of the gateway). The order
     * returns to "unpaid" so a fresh attempt remains possible.
     */
    public function cancelPayment(Payment $payment, ?string $reason = null): void
    {
        if ($payment->status === Payment::STATUS_SUCCESS) {
            return;
        }

        $payment->update([
            'status' => Payment::STATUS_CANCELLED,
            'gateway_response' => $reason,
        ]);

        $order = $payment->order;
        if ($order) {
            $order->update(['payment_status' => \App\Models\Order::PAYMENT_UNPAID]);

            if ($order->status === \App\Models\Order::STATUS_PAYMENT_PROCESSING
                && $order->canTransitionTo(\App\Models\Order::STATUS_PENDING_PAYMENT)) {
                $order->update(['status' => \App\Models\Order::STATUS_PENDING_PAYMENT]);
            }
        }
    }

    private function notifyAdminsAfterCommit(string $type, string $notificationClass, ?\App\Models\Order $order, string $title, string $message): void
    {
        if (! $order) {
            return;
        }

        DB::afterCommit(function () use ($type, $notificationClass, $order, $title, $message): void {
            try {
                $payload = (new $notificationClass($order))->toArray($order);

                $admins = User::query()
                    ->whereHas('roles', fn ($query) => $query->whereIn('role_name', ['admin', 'مدیر']))
                    ->get();

                foreach ($admins as $admin) {
                    UserNotification::create([
                        'user_id' => $admin->id,
                        'type' => $type,
                        'title' => $title,
                        'message' => $message,
                        'data' => $payload['data'] ?? null,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('payment notification failed', ['error' => $e->getMessage()]);
            }
        });
    }
}

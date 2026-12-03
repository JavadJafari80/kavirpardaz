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
     * Authoritative confirmation. Idempotent under row lock.
     * Supports full gateway pay, partial (wallet hold + gateway), and wallet top-up.
     */
    public function confirmPayment(Payment $payment, ?string $gatewayResponseCode = null, ?string $gatewayTransactionId = null, ?array $verifyResponse = null): void
    {
        DB::transaction(function () use ($payment, $gatewayResponseCode, $gatewayTransactionId, $verifyResponse) {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === Payment::STATUS_SUCCESS) {
                return;
            }

            $order = $locked->order_id
                ? \Packages\Sales\Models\Order::query()->whereKey($locked->order_id)->lockForUpdate()->first()
                : null;

            if ($order) {
                $outstanding = $order->getOutstandingAmount();
                $held = (string) \App\Models\WalletHold::query()
                    ->where('order_id', $order->id)
                    ->where('status', \App\Models\WalletHold::STATUS_HELD)
                    ->sum('amount');
                $expectedGateway = bcsub($outstanding, $held, 2);

                if (bccomp((string) $locked->amount, $expectedGateway, 2) !== 0) {
                    Log::error('payment amount mismatch — refusing confirmation', [
                        'payment' => $locked->transaction_reference,
                        'payment_amount' => (string) $locked->amount,
                        'expected_gateway' => $expectedGateway,
                        'order_total' => (string) $order->total_amount,
                    ]);

                    $this->markFailedLocked($locked, $order, 'مبلغ تراکنش با مبلغ سفارش مطابقت ندارد.');

                    return;
                }
            }

            $locked->update([
                'status' => Payment::STATUS_SUCCESS,
                'gateway_response_code' => $gatewayResponseCode,
                'gateway_transaction_id' => $gatewayTransactionId,
                'verify_response' => $verifyResponse,
                'paid_at' => now(),
            ]);

            if ($order) {
                $newPaid = bcadd((string) $order->paid_amount, (string) $locked->amount, 2);
                $order->update([
                    'paid_amount' => $newPaid,
                    'paid_at' => now(),
                ]);

                try {
                    app(\App\Services\Wallet\WalletCheckoutService::class)->captureHoldsForOrder($order->fresh());
                } catch (\Throwable $e) {
                    report($e);
                }

                $order->refresh();
                if ($order->isFullyPaid()) {
                    $order->update(['payment_status' => \Packages\Sales\Models\Order::PAYMENT_PAID]);
                    if ($order->canTransitionTo(\Packages\Sales\Models\Order::STATUS_PAID)) {
                        $order->update(['status' => \Packages\Sales\Models\Order::STATUS_PAID]);
                    }
                }

                if ($order->source === \Packages\Sales\Models\Order::SOURCE_WALLET_TOPUP) {
                    try {
                        $tx = app(\App\Services\Wallet\WalletTopUpService::class)->creditFromSuccessfulPayment($locked->fresh());
                        if ($tx && $order->user?->phone) {
                            \App\Jobs\SendSmsPatternJob::dispatch(
                                'customer.wallet_charge',
                                (string) $order->user->phone,
                                ['AMOUNT' => number_format((float) $locked->amount)],
                                ['dedupe_key' => 'wallet_deposit_sms:'.$tx->id, 'dedupe_seconds' => 3600]
                            );
                            app(\App\Services\Account\AccountService::class)->notifyUser(
                                $order->user,
                                'wallet_deposit',
                                'شارژ کیف پول موفق',
                                'مبلغ '.$locked->amount.' تومان به کیف پول شما اضافه شد.',
                                ['transaction_uuid' => $tx->uuid]
                            );
                        }
                    } catch (\Throwable $e) {
                        report($e);
                    }
                }

                try {
                    app(\Packages\Sales\Services\PhoneQuotes\PhoneQuoteService::class)->markPaidFromOrder($order->fresh());
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            $this->notifyAdminsAfterCommit(
                'payment_confirmed',
                PaymentConfirmedNotification::class,
                $order,
                'پرداخت تایید شد: '.($order?->order_number ?? $locked->transaction_reference),
                'مبلغ '.$locked->amount.' برای سفارش '.($order?->order_number ?? '-').' پرداخت شد.'
            );
        });
    }

    public function failPayment(Payment $payment, ?string $reason = null): void
    {
        DB::transaction(function () use ($payment, $reason) {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = $locked->order_id
                ? \Packages\Sales\Models\Order::query()->whereKey($locked->order_id)->lockForUpdate()->first()
                : null;
            $this->markFailedLocked($locked, $order, $reason);
        });
    }

    private function markFailedLocked(Payment $payment, ?\Packages\Sales\Models\Order $order, ?string $reason = null): void
    {
        if ($payment->status === Payment::STATUS_SUCCESS) {
            return;
        }

        $payment->update([
            'status' => Payment::STATUS_FAILED,
            'gateway_response' => $reason,
        ]);

        if ($order) {
            try {
                app(\App\Services\Wallet\WalletCheckoutService::class)->releaseHoldsForOrder($order);
            } catch (\Throwable $e) {
                report($e);
            }

            $order->update(['payment_status' => \Packages\Sales\Models\Order::PAYMENT_FAILED]);

            if ($order->status === \Packages\Sales\Models\Order::STATUS_PAYMENT_PROCESSING
                && $order->canTransitionTo(\Packages\Sales\Models\Order::STATUS_PENDING_PAYMENT)) {
                $order->update(['status' => \Packages\Sales\Models\Order::STATUS_PENDING_PAYMENT]);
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
            try {
                app(\App\Services\Wallet\WalletCheckoutService::class)->releaseHoldsForOrder($order);
            } catch (\Throwable $e) {
                report($e);
            }

            $order->update(['payment_status' => \Packages\Sales\Models\Order::PAYMENT_UNPAID]);

            if ($order->status === \Packages\Sales\Models\Order::STATUS_PAYMENT_PROCESSING
                && $order->canTransitionTo(\Packages\Sales\Models\Order::STATUS_PENDING_PAYMENT)) {
                $order->update(['status' => \Packages\Sales\Models\Order::STATUS_PENDING_PAYMENT]);
            }
        }
    }

    private function notifyAdminsAfterCommit(string $type, string $notificationClass, ?\Packages\Sales\Models\Order $order, string $title, string $message): void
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

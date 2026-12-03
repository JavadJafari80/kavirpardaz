<?php

namespace App\Services\Wallet;

use Packages\Sales\Models\Order;
use App\Models\User;
use App\Models\WalletHold;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WalletCheckoutService
{
    public function __construct(
        private WalletService $wallets,
        private WalletLedgerService $ledger,
        private WalletHoldService $holds,
    ) {}

    public function isEligibleOrder(Order $order): bool
    {
        if ($order->source === Order::SOURCE_WALLET_TOPUP) {
            return false;
        }

        if ($order->source === Order::SOURCE_HARDWARE || $order->isHardwareOrder()) {
            return false;
        }

        return $order->isPayable();
    }

    /**
     * Apply wallet to an order.
     *
     * @return array{wallet_applied:string,gateway_amount:string,fully_paid:bool,hold:?WalletHold,purchase:?WalletTransaction}
     */
    public function apply(User $user, Order $order, ?string $requestedAmount = null): array
    {
        if (! $this->isEligibleOrder($order)) {
            throw ValidationException::withMessages(['wallet' => 'این سفارش مشمول پرداخت با کیف پول نیست.']);
        }

        if (! $this->userOwnsOrder($user, $order)) {
            throw ValidationException::withMessages(['wallet' => 'مالکیت سفارش با حساب شما مطابقت ندارد.']);
        }

        $outstanding = $order->getOutstandingAmount();
        if (bccomp($outstanding, '0', 2) <= 0) {
            return [
                'wallet_applied' => '0.00',
                'gateway_amount' => '0.00',
                'fully_paid' => true,
                'hold' => null,
                'purchase' => null,
            ];
        }

        $available = $this->wallets->availableBalance($user);
        $apply = $outstanding;
        if ($requestedAmount !== null && $requestedAmount !== '') {
            $requestedAmount = number_format((float) str_replace(',', '', $requestedAmount), 2, '.', '');
            if (bccomp($requestedAmount, '0', 2) < 0) {
                throw ValidationException::withMessages(['wallet_amount' => 'مبلغ کیف پول نامعتبر است.']);
            }
            $apply = bccomp($requestedAmount, $outstanding, 2) < 0 ? $requestedAmount : $outstanding;
        }

        if (bccomp($apply, $available, 2) > 0) {
            $apply = $available;
        }

        if (bccomp($apply, '0', 2) <= 0) {
            return [
                'wallet_applied' => '0.00',
                'gateway_amount' => $outstanding,
                'fully_paid' => false,
                'hold' => null,
                'purchase' => null,
            ];
        }

        $gatewayAmount = bcsub($outstanding, $apply, 2);

        return DB::transaction(function () use ($user, $order, $apply, $gatewayAmount) {
            if (bccomp($gatewayAmount, '0', 2) === 0) {
                $tx = $this->ledger->debit(
                    $user,
                    $apply,
                    WalletTransaction::TYPE_PURCHASE,
                    'پرداخت کامل سفارش '.$order->order_number.' با کیف پول',
                    'order:'.$order->id.':wallet_purchase',
                    $order,
                    null,
                    $order->id,
                );

                $order->refresh();
                $newPaid = bcadd((string) $order->paid_amount, $apply, 2);
                $order->update([
                    'paid_amount' => $newPaid,
                    'payment_status' => Order::PAYMENT_PAID,
                    'paid_at' => now(),
                ]);
                if ($order->canTransitionTo(Order::STATUS_PAID)) {
                    $order->update(['status' => Order::STATUS_PAID]);
                }

                try {
                    app(\Packages\Sales\Services\PhoneQuotes\PhoneQuoteService::class)->markPaidFromOrder($order->fresh());
                } catch (\Throwable $e) {
                    report($e);
                }

                return [
                    'wallet_applied' => $apply,
                    'gateway_amount' => '0.00',
                    'fully_paid' => true,
                    'hold' => null,
                    'purchase' => $tx,
                ];
            }

            $hold = $this->holds->hold(
                $user,
                $order,
                $apply,
                'order:'.$order->id.':wallet_hold'
            );

            return [
                'wallet_applied' => $apply,
                'gateway_amount' => $gatewayAmount,
                'fully_paid' => false,
                'hold' => $hold,
                'purchase' => null,
            ];
        });
    }

    public function captureHoldsForOrder(Order $order): void
    {
        foreach ($this->holds->heldForOrder($order) as $hold) {
            $this->holds->capture($hold);
            $order->refresh();
            $newPaid = bcadd((string) $order->paid_amount, (string) $hold->amount, 2);
            $order->update(['paid_amount' => $newPaid]);
        }
    }

    public function releaseHoldsForOrder(Order $order): void
    {
        foreach ($this->holds->heldForOrder($order) as $hold) {
            $this->holds->release($hold);
        }
    }

    public function userOwnsOrder(User $user, Order $order): bool
    {
        if ($order->user_id) {
            return (int) $order->user_id === (int) $user->id;
        }

        $mobile = preg_replace('/\D+/', '', (string) ($order->buyer_mobile ?: $order->customer?->mobile));
        $userMobile = preg_replace('/\D+/', '', (string) $user->phone);

        return $mobile !== '' && $userMobile !== '' && $mobile === $userMobile;
    }
}

<?php

namespace App\Services\Wallet;

use Packages\Sales\Models\Order;
use Packages\Sales\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Account\AccountService;
use App\Services\PaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WalletTopUpService
{
    public const MIN_AMOUNT = '10000';

    public const MAX_AMOUNT = '500000000';

    public function __construct(
        private WalletService $wallets,
        private WalletLedgerService $ledger,
        private PaymentService $payments,
        private AccountService $accounts,
    ) {}

    public function createTopUpOrder(User $user, string $amount): Order
    {
        $amount = number_format((float) str_replace(',', '', $amount), 2, '.', '');
        if (bccomp($amount, self::MIN_AMOUNT, 2) < 0) {
            throw ValidationException::withMessages([
                'amount' => 'حداقل مبلغ شارژ '.number_format((float) self::MIN_AMOUNT).' تومان است.',
            ]);
        }
        if (bccomp($amount, self::MAX_AMOUNT, 2) > 0) {
            throw ValidationException::withMessages([
                'amount' => 'سقف مبلغ شارژ رعایت نشده است.',
            ]);
        }

        $this->wallets->getOrCreateFor($user);
        $customer = $this->accounts->ensureCustomerFor($user);

        return DB::transaction(function () use ($user, $amount, $customer) {
            $order = Order::query()->create([
                'order_number' => $this->generateOrderNumber(),
                'tracking_code' => strtoupper(Str::random(12)),
                'user_id' => $user->id,
                'customer_id' => $customer->id,
                'source' => Order::SOURCE_WALLET_TOPUP,
                'status' => Order::STATUS_PENDING_PAYMENT,
                'payment_status' => Order::PAYMENT_UNPAID,
                'fulfillment_status' => Order::FULFILLMENT_PENDING,
                'subtotal' => $amount,
                'discount_amount' => '0.00',
                'tax_amount' => '0.00',
                'shipping_amount' => '0.00',
                'total_amount' => $amount,
                'paid_amount' => '0.00',
                'buyer_name' => trim($user->name.' '.($user->last_name ?? '')),
                'buyer_mobile' => $user->phone,
                'snapshot' => [
                    'type' => 'wallet_topup',
                    'currency' => 'تومان',
                    'user_id' => $user->id,
                ],
            ]);

            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => null,
                'product_name_snapshot' => 'شارژ کیف پول',
                'sku_snapshot' => 'WALLET-TOPUP',
                'quantity' => 1,
                'unit_price' => $amount,
                'line_total' => $amount,
            ]);

            return $order;
        });
    }

    public function creditFromSuccessfulPayment(Payment $payment): ?WalletTransaction
    {
        $order = $payment->order;
        if (! $order || $order->source !== Order::SOURCE_WALLET_TOPUP) {
            return null;
        }

        $user = $order->user_id ? User::query()->find($order->user_id) : null;
        if (! $user) {
            return null;
        }

        $amount = (string) $payment->amount;
        $tx = $this->ledger->credit(
            $user,
            $amount,
            WalletTransaction::TYPE_DEPOSIT,
            'شارژ کیف پول از درگاه — '.$payment->transaction_reference,
            'payment:'.$payment->id.':deposit',
            $payment,
            $payment->id,
            $order->id,
            null,
            ['gateway' => $payment->gateway]
        );

        if ($order->canTransitionTo(Order::STATUS_COMPLETED)) {
            $order->update([
                'status' => Order::STATUS_COMPLETED,
                'fulfillment_status' => Order::FULFILLMENT_COMPLETED,
            ]);
        }

        return $tx;
    }

    private function generateOrderNumber(): string
    {
        for ($i = 0; $i < 8; $i++) {
            $number = 'W-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
            if (! Order::query()->where('order_number', $number)->exists()) {
                return $number;
            }
        }

        return 'W-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4));
    }
}

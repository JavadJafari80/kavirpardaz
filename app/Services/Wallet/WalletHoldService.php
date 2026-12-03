<?php

namespace App\Services\Wallet;

use Packages\Sales\Models\Order;
use App\Models\User;
use App\Models\WalletHold;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WalletHoldService
{
    public function __construct(
        private WalletService $wallets,
        private WalletLedgerService $ledger,
    ) {}

    public function hold(User $user, Order $order, string $amount, string $idempotencyKey): WalletHold
    {
        if (bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'مبلغ رزرو اعتبار نامعتبر است.']);
        }

        return DB::transaction(function () use ($user, $order, $amount, $idempotencyKey) {
            $existing = WalletHold::query()->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
            if ($existing) {
                return $existing;
            }

            $wallet = $this->ledger->lockWallet($user);
            if (bccomp((string) $wallet->available_balance, $amount, 2) < 0) {
                throw ValidationException::withMessages(['wallet' => 'موجودی کیف پول کافی نیست.']);
            }

            $wallet->update([
                'available_balance' => bcsub((string) $wallet->available_balance, $amount, 2),
                'held_balance' => bcadd((string) $wallet->held_balance, $amount, 2),
            ]);

            return WalletHold::query()->create([
                'wallet_id' => $wallet->id,
                'order_id' => $order->id,
                'amount' => $amount,
                'status' => WalletHold::STATUS_HELD,
                'idempotency_key' => $idempotencyKey,
            ]);
        });
    }

    public function capture(WalletHold $hold, ?User $actor = null): ?WalletTransaction
    {
        return DB::transaction(function () use ($hold, $actor) {
            /** @var WalletHold $locked */
            $locked = WalletHold::query()->whereKey($hold->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === WalletHold::STATUS_CAPTURED) {
                return $locked->transaction;
            }

            if ($locked->status !== WalletHold::STATUS_HELD) {
                return null;
            }

            $wallet = $locked->wallet()->lockForUpdate()->firstOrFail();
            $amount = (string) $locked->amount;

            if (bccomp((string) $wallet->held_balance, $amount, 2) < 0) {
                throw ValidationException::withMessages(['wallet' => 'موجودی مسدودشده برای تسویه کافی نیست.']);
            }

            $before = (string) $wallet->available_balance;
            // held decreases; available already reduced at hold time — purchase ledger uses available_after hold = same available
            $tx = WalletTransaction::query()->create([
                'wallet_id' => $wallet->id,
                'type' => WalletTransaction::TYPE_PURCHASE,
                'direction' => WalletTransaction::DIRECTION_DEBIT,
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $before,
                'status' => WalletTransaction::STATUS_COMPLETED,
                'description' => 'پرداخت سفارش '.$locked->order?->order_number.' از اعتبار مسدودشده کیف پول',
                'reference_type' => $locked->order?->getMorphClass(),
                'reference_id' => $locked->order_id,
                'order_id' => $locked->order_id,
                'actor_user_id' => $actor?->id,
                'idempotency_key' => 'hold_capture:'.$locked->id,
                'meta' => ['hold_id' => $locked->id],
                'completed_at' => now(),
            ]);

            $wallet->update([
                'held_balance' => bcsub((string) $wallet->held_balance, $amount, 2),
            ]);

            $locked->update([
                'status' => WalletHold::STATUS_CAPTURED,
                'wallet_transaction_id' => $tx->id,
                'captured_at' => now(),
            ]);

            return $tx;
        });
    }

    public function release(WalletHold $hold): void
    {
        DB::transaction(function () use ($hold) {
            /** @var WalletHold $locked */
            $locked = WalletHold::query()->whereKey($hold->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== WalletHold::STATUS_HELD) {
                return;
            }

            $wallet = $locked->wallet()->lockForUpdate()->firstOrFail();
            $amount = (string) $locked->amount;

            $wallet->update([
                'available_balance' => bcadd((string) $wallet->available_balance, $amount, 2),
                'held_balance' => bcsub((string) $wallet->held_balance, $amount, 2),
            ]);

            $locked->update([
                'status' => WalletHold::STATUS_RELEASED,
                'released_at' => now(),
            ]);
        });
    }

    public function activeHoldForOrder(Order $order): ?WalletHold
    {
        return WalletHold::query()
            ->where('order_id', $order->id)
            ->where('status', WalletHold::STATUS_HELD)
            ->latest('id')
            ->first();
    }

    /**
     * @return \Illuminate\Support\Collection<int, WalletHold>
     */
    public function heldForOrder(Order $order)
    {
        return WalletHold::query()
            ->where('order_id', $order->id)
            ->where('status', WalletHold::STATUS_HELD)
            ->get();
    }
}

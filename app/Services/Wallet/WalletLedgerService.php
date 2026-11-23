<?php

namespace App\Services\Wallet;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WalletLedgerService
{
    public function __construct(private WalletService $wallets) {}

    /**
     * @param  array<string, mixed>  $meta
     */
    public function credit(
        User $user,
        string $amount,
        string $type,
        string $description,
        string $idempotencyKey,
        ?Model $reference = null,
        ?int $paymentId = null,
        ?int $orderId = null,
        ?User $actor = null,
        array $meta = [],
    ): WalletTransaction {
        $this->assertPositiveAmount($amount);

        return DB::transaction(function () use ($user, $amount, $type, $description, $idempotencyKey, $reference, $paymentId, $orderId, $actor, $meta) {
            if ($existing = $this->findCompletedByKey($idempotencyKey)) {
                return $existing;
            }

            $wallet = $this->lockWallet($user);
            $before = (string) $wallet->available_balance;
            $after = bcadd($before, $amount, 2);

            $tx = WalletTransaction::query()->create([
                'wallet_id' => $wallet->id,
                'type' => $type,
                'direction' => WalletTransaction::DIRECTION_CREDIT,
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'status' => WalletTransaction::STATUS_COMPLETED,
                'description' => $description,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'payment_id' => $paymentId,
                'order_id' => $orderId,
                'actor_user_id' => $actor?->id,
                'idempotency_key' => $idempotencyKey,
                'meta' => $meta ?: null,
                'completed_at' => now(),
            ]);

            $wallet->update(['available_balance' => $after]);

            return $tx;
        });
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function debit(
        User $user,
        string $amount,
        string $type,
        string $description,
        string $idempotencyKey,
        ?Model $reference = null,
        ?int $paymentId = null,
        ?int $orderId = null,
        ?User $actor = null,
        array $meta = [],
    ): WalletTransaction {
        $this->assertPositiveAmount($amount);

        return DB::transaction(function () use ($user, $amount, $type, $description, $idempotencyKey, $reference, $paymentId, $orderId, $actor, $meta) {
            if ($existing = $this->findCompletedByKey($idempotencyKey)) {
                return $existing;
            }

            $wallet = $this->lockWallet($user);
            $before = (string) $wallet->available_balance;

            if (bccomp($before, $amount, 2) < 0) {
                throw ValidationException::withMessages([
                    'wallet' => 'موجودی کیف پول کافی نیست.',
                ]);
            }

            $after = bcsub($before, $amount, 2);

            $tx = WalletTransaction::query()->create([
                'wallet_id' => $wallet->id,
                'type' => $type,
                'direction' => WalletTransaction::DIRECTION_DEBIT,
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'status' => WalletTransaction::STATUS_COMPLETED,
                'description' => $description,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'payment_id' => $paymentId,
                'order_id' => $orderId,
                'actor_user_id' => $actor?->id,
                'idempotency_key' => $idempotencyKey,
                'meta' => $meta ?: null,
                'completed_at' => now(),
            ]);

            $wallet->update(['available_balance' => $after]);

            return $tx;
        });
    }

    public function findCompletedByKey(string $idempotencyKey): ?WalletTransaction
    {
        return WalletTransaction::query()
            ->where('idempotency_key', $idempotencyKey)
            ->where('status', WalletTransaction::STATUS_COMPLETED)
            ->first();
    }

    public function lockWallet(User $user): Wallet
    {
        $this->wallets->getOrCreateFor($user);

        return Wallet::query()
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function assertPositiveAmount(string $amount): void
    {
        if (bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'مبلغ باید بزرگ‌تر از صفر باشد.',
            ]);
        }
    }
}

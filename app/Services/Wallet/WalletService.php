<?php

namespace App\Services\Wallet;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function getOrCreateFor(User $user): Wallet
    {
        $existing = Wallet::query()->where('user_id', $user->id)->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($user) {
            $locked = Wallet::query()->where('user_id', $user->id)->lockForUpdate()->first();
            if ($locked) {
                return $locked;
            }

            return Wallet::query()->create([
                'user_id' => $user->id,
                'available_balance' => '0.00',
                'held_balance' => '0.00',
            ]);
        });
    }

    public function findFor(User $user): ?Wallet
    {
        return Wallet::query()->where('user_id', $user->id)->first();
    }

    public function availableBalance(User $user): string
    {
        $wallet = $this->findFor($user);

        return $wallet ? (string) $wallet->available_balance : '0.00';
    }
}

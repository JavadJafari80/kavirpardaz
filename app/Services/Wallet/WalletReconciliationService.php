<?php

namespace App\Services\Wallet;

use App\Models\Wallet;
use App\Models\WalletHold;
use App\Models\WalletTransaction;
use Illuminate\Support\Collection;

class WalletReconciliationService
{
    /**
     * @return Collection<int, array{wallet_id:int,user_id:int,available:string,held:string,ledger_net:string,held_sum:string,ok:bool}>
     */
    public function mismatches(?int $limit = 100): Collection
    {
        $out = collect();

        Wallet::query()->orderBy('id')->chunkById(100, function ($wallets) use (&$out, $limit) {
            foreach ($wallets as $wallet) {
                if ($limit !== null && $out->count() >= $limit) {
                    return false;
                }

                $credits = (string) WalletTransaction::query()
                    ->where('wallet_id', $wallet->id)
                    ->where('status', WalletTransaction::STATUS_COMPLETED)
                    ->where('direction', WalletTransaction::DIRECTION_CREDIT)
                    ->sum('amount');

                $debits = (string) WalletTransaction::query()
                    ->where('wallet_id', $wallet->id)
                    ->where('status', WalletTransaction::STATUS_COMPLETED)
                    ->where('direction', WalletTransaction::DIRECTION_DEBIT)
                    ->sum('amount');

                // Purchases captured from holds also debit ledger with balance_after==balance_before;
                // net available should equal credits - (debits that reduced available).
                // Simpler invariant: available + held == credits - purchase_debits_from_available
                // Practical check used in plan: available+held vs ledger net of non-hold-purchase debits
                // is brittle. Prefer:
                // held_balance == sum(active holds)
                // available_balance == credits - all completed debits that reduced available
                // For hold-capture purchase, available unchanged so debit shouldn't count against available.
                $availableDebits = (string) WalletTransaction::query()
                    ->where('wallet_id', $wallet->id)
                    ->where('status', WalletTransaction::STATUS_COMPLETED)
                    ->where('direction', WalletTransaction::DIRECTION_DEBIT)
                    ->where(function ($q) {
                        $q->whereNull('meta')
                            ->orWhereRaw("JSON_EXTRACT(meta, '$.hold_id') IS NULL");
                    })
                    ->sum('amount');

                $expectedAvailable = bcsub($credits, $availableDebits, 2);
                $heldSum = (string) WalletHold::query()
                    ->where('wallet_id', $wallet->id)
                    ->where('status', WalletHold::STATUS_HELD)
                    ->sum('amount');

                $ok = bccomp((string) $wallet->available_balance, $expectedAvailable, 2) === 0
                    && bccomp((string) $wallet->held_balance, $heldSum, 2) === 0;

                if (! $ok) {
                    $out->push([
                        'wallet_id' => $wallet->id,
                        'user_id' => $wallet->user_id,
                        'available' => (string) $wallet->available_balance,
                        'held' => (string) $wallet->held_balance,
                        'ledger_net' => $expectedAvailable,
                        'held_sum' => $heldSum,
                        'ok' => false,
                    ]);
                }
            }

            return null;
        });

        return $out;
    }
}

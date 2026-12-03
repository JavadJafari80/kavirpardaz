<?php

namespace Packages\Marketing\Services;

use Packages\Marketing\Models\MarketerCommission;
use Packages\Marketing\Models\MarketerOrder;
use Packages\Marketing\Models\MarketerProfile;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\ActivityLogger;
use App\Services\Wallet\WalletLedgerService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommissionService
{
    public function __construct(
        private CommissionRateService $rates,
        private WalletLedgerService $ledger,
    ) {}

    public function creditForApprovedOrder(MarketerOrder $order, User $actor): MarketerCommission
    {
        return DB::transaction(function () use ($order, $actor) {
            /** @var MarketerOrder $lockedOrder */
            $lockedOrder = MarketerOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== MarketerOrder::STATUS_APPROVED) {
                throw ValidationException::withMessages(['order' => 'فقط سفارش تأییدشده پورسانت می‌گیرد.']);
            }

            $existing = MarketerCommission::query()
                ->where('marketer_order_id', $lockedOrder->id)
                ->lockForUpdate()
                ->first();
            if ($existing) {
                return $existing;
            }

            $marketer = $lockedOrder->marketer()->firstOrFail();
            $product = $lockedOrder->product()->firstOrFail();
            $resolved = $this->rates->resolveEffectiveRate($marketer, $product);
            if (! $resolved) {
                throw ValidationException::withMessages([
                    'rate' => 'نرخ پورسانت برای این محصول تعریف نشده است.',
                ]);
            }

            $saleAmount = $lockedOrder->commissionBaseAmount();
            $commissionAmount = $this->rates->calculateAmount($saleAmount, $resolved['rate_percent']);

            $tx = $this->ledger->credit(
                $marketer,
                $commissionAmount,
                WalletTransaction::TYPE_COMMISSION_CREDIT,
                'پورسانت سفارش '.$lockedOrder->order_number,
                'marketer_commission:'.$lockedOrder->id,
                $lockedOrder,
                null,
                null,
                $actor,
                [
                    'marketer_order_id' => $lockedOrder->id,
                    'rate_percent' => $resolved['rate_percent'],
                    'rate_source' => $resolved['source'],
                ]
            );

            try {
                $commission = MarketerCommission::query()->create([
                    'marketer_order_id' => $lockedOrder->id,
                    'marketer_user_id' => $marketer->id,
                    'product_id' => $product->id,
                    'sale_amount' => $saleAmount,
                    'rate_percent' => $resolved['rate_percent'],
                    'rate_source' => $resolved['source'],
                    'commission_amount' => $commissionAmount,
                    'status' => MarketerCommission::STATUS_CREDITED,
                    'wallet_transaction_id' => $tx->id,
                    'snapshot' => [
                        'sale_amount' => $saleAmount,
                        'rate_percent' => $resolved['rate_percent'],
                        'rate_source' => $resolved['source'],
                        'commission_amount' => $commissionAmount,
                        'order_number' => $lockedOrder->order_number,
                        'approved_amount' => (string) $lockedOrder->approved_amount,
                    ],
                ]);
            } catch (QueryException $e) {
                if ($this->isUniqueViolation($e)) {
                    return MarketerCommission::query()
                        ->where('marketer_order_id', $lockedOrder->id)
                        ->firstOrFail();
                }
                throw $e;
            }

            ActivityLogger::log('marketer.commission_credit', 'ثبت پورسانت', 'marketer', $commission, [
                'order_id' => $lockedOrder->id,
                'commission_amount' => $commissionAmount,
            ]);

            return $commission;
        });
    }

    public function reverse(MarketerCommission $commission, User $actor, string $reason): MarketerCommission
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'دلیل برگشت پورسانت الزامی است.']);
        }

        return DB::transaction(function () use ($commission, $actor, $reason) {
            /** @var MarketerCommission $locked */
            $locked = MarketerCommission::query()->whereKey($commission->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === MarketerCommission::STATUS_REVERSED) {
                return $locked;
            }

            $amount = (string) $locked->commission_amount;
            $marketer = User::query()->findOrFail($locked->marketer_user_id);
            $wallet = $this->ledger->lockWallet($marketer);
            $available = (string) $wallet->available_balance;

            if (bccomp($available, $amount, 2) >= 0) {
                $this->ledger->debit(
                    $marketer,
                    $amount,
                    WalletTransaction::TYPE_COMMISSION_REVERSAL,
                    'برگشت پورسانت سفارش #'.$locked->marketer_order_id.' — '.$reason,
                    'marketer_commission_reversal:'.$locked->id,
                    $locked,
                    null,
                    null,
                    $actor,
                    ['reason' => $reason]
                );
            } else {
                if (bccomp($available, '0', 2) > 0) {
                    $this->ledger->debit(
                        $marketer,
                        $available,
                        WalletTransaction::TYPE_COMMISSION_REVERSAL,
                        'برگشت جزئی پورسانت — '.$reason,
                        'marketer_commission_reversal_partial:'.$locked->id,
                        $locked,
                        null,
                        null,
                        $actor,
                        ['reason' => $reason]
                    );
                }

                $debt = bcsub($amount, $available, 2);
                if (bccomp($debt, '0', 2) > 0) {
                    $profile = MarketerProfile::query()->where('user_id', $marketer->id)->lockForUpdate()->first();
                    if ($profile) {
                        $profile->update([
                            'commission_debt' => bcadd((string) $profile->commission_debt, $debt, 2),
                        ]);
                    }
                }
            }

            $locked->update(['status' => MarketerCommission::STATUS_REVERSED]);
            ActivityLogger::log('marketer.commission_reverse', 'برگشت پورسانت', 'marketer', $locked, [
                'reason' => $reason,
                'order_id' => $locked->marketer_order_id,
            ]);

            return $locked->fresh();
        });
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        $code = (string) ($e->errorInfo[1] ?? '');
        $sqlState = (string) ($e->errorInfo[0] ?? '');

        return $sqlState === '23000' || in_array($code, ['1062', '19'], true) || str_contains(strtolower($e->getMessage()), 'unique');
    }
}

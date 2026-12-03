<?php

namespace App\Services\Wallet;

use App\Jobs\SendSmsPatternJob;
use Packages\Consultation\Models\ConsultationReservation;
use Packages\Sales\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Account\AccountService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ConsultationWalletRefundService
{
    public const REFUND_HOURS_BEFORE = 12;

    public function __construct(
        private WalletLedgerService $ledger,
        private AccountService $accounts,
    ) {}

    public function refundIfEligible(ConsultationReservation $reservation, ?User $actor = null): ?WalletTransaction
    {
        return DB::transaction(function () use ($reservation, $actor) {
            /** @var ConsultationReservation $locked */
            $locked = ConsultationReservation::query()
                ->whereKey($reservation->id)
                ->lockForUpdate()
                ->firstOrFail();

            $idempotency = 'consultation_refund:'.$locked->id;
            if ($existing = $this->ledger->findCompletedByKey($idempotency)) {
                return $existing;
            }

            if ($locked->status !== ConsultationReservation::STATUS_CANCELLED) {
                return null;
            }

            if (! $locked->paid_at && (! $locked->order || $locked->order->payment_status !== Order::PAYMENT_PAID)) {
                return null;
            }

            $order = $locked->order_id
                ? Order::query()->whereKey($locked->order_id)->lockForUpdate()->first()
                : null;

            if (! $order || $order->payment_status !== Order::PAYMENT_PAID) {
                return null;
            }

            if (! $locked->starts_at || $locked->starts_at->lte(now()->addHours(self::REFUND_HOURS_BEFORE))) {
                Log::info('consultation refund skipped: inside no-refund window', [
                    'reservation' => $locked->reservation_number,
                    'starts_at' => optional($locked->starts_at)->toDateTimeString(),
                ]);

                return null;
            }

            $paid = (string) Payment::query()
                ->where('order_id', $order->id)
                ->where('status', Payment::STATUS_SUCCESS)
                ->sum('amount');

            // Also include wallet-only purchases already on paid_amount when no gateway payment
            if (bccomp($paid, '0', 2) <= 0) {
                $paid = (string) $order->paid_amount;
            }

            if (bccomp($paid, '0', 2) <= 0) {
                return null;
            }

            $user = $this->resolveUser($locked, $order);
            if (! $user) {
                Log::warning('consultation refund skipped: no user wallet owner', [
                    'reservation' => $locked->reservation_number,
                ]);

                return null;
            }

            $tx = $this->ledger->credit(
                $user,
                $paid,
                WalletTransaction::TYPE_CONSULTATION_REFUND,
                'بازگشت وجه بابت لغو مشاوره '.$locked->reservation_number,
                $idempotency,
                $locked,
                null,
                $order->id,
                $actor,
                [
                    'reservation_number' => $locked->reservation_number,
                    'starts_at' => $locked->starts_at?->toDateTimeString(),
                ]
            );

            if ($order->canTransitionTo(Order::STATUS_REFUNDED)) {
                $order->update([
                    'status' => Order::STATUS_REFUNDED,
                    'payment_status' => Order::PAYMENT_REFUNDED,
                ]);
            }

            if ($locked->canTransitionTo(ConsultationReservation::STATUS_REFUNDED)) {
                $locked->update(['status' => ConsultationReservation::STATUS_REFUNDED]);
                $locked->statusHistories()->create([
                    'from_status' => ConsultationReservation::STATUS_CANCELLED,
                    'to_status' => ConsultationReservation::STATUS_REFUNDED,
                    'user_id' => $actor?->id,
                    'note' => 'بازپرداخت خودکار به کیف پول',
                ]);
            }

            $this->accounts->notifyUser(
                $user,
                'wallet_consultation_refund',
                'بازگشت وجه به کیف پول',
                'مبلغ '.$paid.' تومان بابت لغو مشاوره '.$locked->reservation_number.' به کیف پول شما بازگشت.',
                ['reservation_id' => $locked->id, 'transaction_uuid' => $tx->uuid]
            );

            if ($user->phone) {
                SendSmsPatternJob::dispatch(
                    'customer.wallet_charge',
                    (string) $user->phone,
                    ['AMOUNT' => number_format((float) $paid)],
                    ['dedupe_key' => 'wallet_refund_sms:'.$tx->id, 'dedupe_seconds' => 3600]
                );
            }

            return $tx;
        });
    }

    private function resolveUser(ConsultationReservation $reservation, Order $order): ?User
    {
        if ($reservation->user_id) {
            return User::query()->find($reservation->user_id);
        }

        if ($order->user_id) {
            return User::query()->find($order->user_id);
        }

        $mobile = $reservation->mobile ?: $order->buyer_mobile;
        if (! $mobile) {
            return null;
        }

        return User::query()->where('phone', $mobile)->first();
    }
}

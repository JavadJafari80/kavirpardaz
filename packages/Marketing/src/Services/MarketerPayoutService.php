<?php

namespace Packages\Marketing\Services;

use Packages\Marketing\Models\MarketerPayoutRequest;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\WalletTransaction;
use App\Services\ActivityLogger;
use App\Services\Wallet\WalletLedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MarketerPayoutService
{
    public function __construct(
        private WalletLedgerService $ledger,
        private MarketerCustomerService $customers,
    ) {}

    /**
     * @param  array{amount: string, iban: string, account_holder: string, description?: string}  $data
     */
    public function request(User $marketer, array $data): MarketerPayoutRequest
    {
        $profile = $this->customers->assertApprovedMarketer($marketer);

        $amount = (string) $data['amount'];
        if (! is_numeric($amount) || bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'مبلغ تسویه نامعتبر است.']);
        }

        $iban = strtoupper(preg_replace('/\s+/', '', (string) $data['iban']));
        if (! preg_match('/^IR\d{24}$/', $iban)) {
            throw ValidationException::withMessages(['iban' => 'شماره شبا معتبر نیست (نمونه: IR + ۲۴ رقم).']);
        }

        $holder = trim((string) $data['account_holder']);
        if ($holder === '') {
            throw ValidationException::withMessages(['account_holder' => 'نام صاحب حساب الزامی است.']);
        }

        return DB::transaction(function () use ($marketer, $profile, $amount, $iban, $holder, $data) {
            // Lock wallet BEFORE balance decision to prevent concurrent overdraw.
            $wallet = $this->ledger->lockWallet($marketer);
            $available = (string) $wallet->available_balance;
            if (bccomp($available, $amount, 2) < 0) {
                throw ValidationException::withMessages([
                    'amount' => 'مبلغ از موجودی قابل برداشت بیشتر است.',
                ]);
            }

            $request = MarketerPayoutRequest::query()->create([
                'request_number' => 'MP-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
                'marketer_user_id' => $marketer->id,
                'amount' => $amount,
                'iban' => $iban,
                'account_holder' => $holder,
                'description' => $data['description'] ?? null,
                'status' => MarketerPayoutRequest::STATUS_PENDING,
            ]);

            $tx = $this->ledger->debit(
                $marketer,
                $amount,
                WalletTransaction::TYPE_PAYOUT_DEBIT,
                'رزرو تسویه '.$request->request_number,
                'marketer_payout_reserve:'.$request->id,
                $request,
                null,
                null,
                $marketer,
            );

            $request->update(['reserve_transaction_id' => $tx->id]);

            $profile->update([
                'iban' => $iban,
                'bank_account_holder' => $holder,
            ]);

            ActivityLogger::log('marketer.payout_request', 'درخواست تسویه', 'marketer', $request, [
                'amount' => $amount,
                'request_number' => $request->request_number,
            ]);

            return $request->fresh();
        });
    }

    public function approve(MarketerPayoutRequest $request, User $admin): MarketerPayoutRequest
    {
        $this->assertAdmin($admin);

        return DB::transaction(function () use ($request, $admin) {
            $locked = $this->lockPending($request);
            $locked->update([
                'status' => MarketerPayoutRequest::STATUS_APPROVED,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            ActivityLogger::log('marketer.payout_approve', 'تأیید درخواست تسویه', 'marketer', $locked);

            return $locked->fresh();
        });
    }

    public function markPaid(
        MarketerPayoutRequest $request,
        User $admin,
        string $trackingCode,
        ?string $paidAmount = null,
        ?string $notes = null,
    ): MarketerPayoutRequest {
        $this->assertAdmin($admin);
        $trackingCode = trim($trackingCode);
        if ($trackingCode === '') {
            throw ValidationException::withMessages(['payment_tracking_code' => 'شماره پیگیری الزامی است.']);
        }

        return DB::transaction(function () use ($request, $admin, $trackingCode, $paidAmount, $notes) {
            /** @var MarketerPayoutRequest $locked */
            $locked = MarketerPayoutRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === MarketerPayoutRequest::STATUS_PAID) {
                return $locked;
            }
            if (! in_array($locked->status, [MarketerPayoutRequest::STATUS_PENDING, MarketerPayoutRequest::STATUS_APPROVED], true)) {
                throw ValidationException::withMessages(['status' => 'این درخواست قابل پرداخت نیست.']);
            }

            $locked->update([
                'status' => MarketerPayoutRequest::STATUS_PAID,
                'payment_tracking_code' => $trackingCode,
                'paid_amount' => $paidAmount !== null && $paidAmount !== '' ? $paidAmount : $locked->amount,
                'paid_at' => now(),
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'status_reason' => $notes,
            ]);

            ActivityLogger::log('marketer.payout_paid', 'ثبت پرداخت تسویه', 'marketer', $locked, [
                'tracking' => $trackingCode,
            ]);
            UserNotification::query()->create([
                'user_id' => $locked->marketer_user_id,
                'title' => 'پرداخت تسویه',
                'message' => 'درخواست '.$locked->request_number.' پرداخت شد.',
                'type' => 'marketer_payout',
                'is_read' => false,
            ]);

            return $locked->fresh();
        });
    }

    public function reject(MarketerPayoutRequest $request, User $admin, string $reason): MarketerPayoutRequest
    {
        $this->assertAdmin($admin);
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'دلیل رد الزامی است.']);
        }

        return $this->releaseReserved($request, $admin, MarketerPayoutRequest::STATUS_REJECTED, $reason, 'marketer.payout_reject');
    }

    public function cancel(MarketerPayoutRequest $request, User $actor, string $reason = 'لغو توسط کاربر'): MarketerPayoutRequest
    {
        $reason = trim($reason) ?: 'لغو درخواست تسویه';

        if (! $actor->isAdmin() && (int) $request->marketer_user_id !== (int) $actor->id) {
            abort(403);
        }

        return $this->releaseReserved(
            $request,
            $actor,
            MarketerPayoutRequest::STATUS_CANCELLED,
            $reason,
            'marketer.payout_cancel'
        );
    }

    private function releaseReserved(
        MarketerPayoutRequest $request,
        User $actor,
        string $toStatus,
        string $reason,
        string $logAction,
    ): MarketerPayoutRequest {
        return DB::transaction(function () use ($request, $actor, $toStatus, $reason, $logAction) {
            /** @var MarketerPayoutRequest $locked */
            $locked = MarketerPayoutRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === $toStatus) {
                return $locked;
            }
            if ($locked->status === MarketerPayoutRequest::STATUS_PAID) {
                throw ValidationException::withMessages(['status' => 'درخواست پرداخت‌شده قابل تغییر نیست.']);
            }
            if ($locked->release_transaction_id) {
                throw ValidationException::withMessages(['status' => 'بازگشت وجه قبلاً انجام شده است.']);
            }
            if (! in_array($locked->status, [MarketerPayoutRequest::STATUS_PENDING, MarketerPayoutRequest::STATUS_APPROVED], true)) {
                throw ValidationException::withMessages(['status' => 'وضعیت درخواست برای آزادسازی مجاز نیست.']);
            }

            $marketer = User::query()->findOrFail($locked->marketer_user_id);
            $this->ledger->lockWallet($marketer);

            $tx = $this->ledger->credit(
                $marketer,
                (string) $locked->amount,
                WalletTransaction::TYPE_PAYOUT_RELEASE,
                'آزادسازی رزرو تسویه '.$locked->request_number,
                'marketer_payout_release:'.$locked->id,
                $locked,
                null,
                null,
                $actor,
                ['reason' => $reason, 'to_status' => $toStatus]
            );

            $locked->update([
                'status' => $toStatus,
                'status_reason' => $reason,
                'reviewed_by' => $actor->isAdmin() ? $actor->id : $locked->reviewed_by,
                'reviewed_at' => now(),
                'release_transaction_id' => $tx->id,
            ]);

            ActivityLogger::log($logAction, 'آزادسازی رزرو تسویه', 'marketer', $locked, [
                'reason' => $reason,
            ]);

            return $locked->fresh();
        });
    }

    private function lockPending(MarketerPayoutRequest $request): MarketerPayoutRequest
    {
        /** @var MarketerPayoutRequest $locked */
        $locked = MarketerPayoutRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
        if ($locked->status !== MarketerPayoutRequest::STATUS_PENDING) {
            throw ValidationException::withMessages(['status' => 'فقط درخواست در انتظار قابل تأیید است.']);
        }

        return $locked;
    }

    private function assertAdmin(User $user): void
    {
        if (! $user->isAdmin()) {
            abort(403);
        }
    }
}

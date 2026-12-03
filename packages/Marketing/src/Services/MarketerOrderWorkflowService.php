<?php

namespace Packages\Marketing\Services;

use Packages\Marketing\Models\MarketerOrder;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarketerOrderWorkflowService
{
    public function __construct(
        private MarketerOrderService $orders,
        private CommissionService $commissions,
    ) {}

    public function markUnderReview(MarketerOrder $order, User $admin): MarketerOrder
    {
        $this->assertAdmin($admin);

        return $this->transition($order, MarketerOrder::STATUS_UNDER_REVIEW, $admin, null);
    }

    public function returnToDraft(MarketerOrder $order, User $admin, string $reason): MarketerOrder
    {
        $this->assertAdmin($admin);
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'دلیل بازگشت الزامی است.']);
        }

        return $this->transition($order, MarketerOrder::STATUS_DRAFT, $admin, $reason, [
            MarketerOrder::STATUS_SUBMITTED,
            MarketerOrder::STATUS_UNDER_REVIEW,
            MarketerOrder::STATUS_REJECTED,
        ]);
    }

    public function reject(MarketerOrder $order, User $admin, string $reason): MarketerOrder
    {
        $this->assertAdmin($admin);
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'دلیل رد الزامی است.']);
        }

        return $this->transition($order, MarketerOrder::STATUS_REJECTED, $admin, $reason, [
            MarketerOrder::STATUS_SUBMITTED,
            MarketerOrder::STATUS_UNDER_REVIEW,
        ]);
    }

    public function approve(MarketerOrder $order, User $admin, ?string $approvedAmount = null, ?string $adminNotes = null): MarketerOrder
    {
        $this->assertAdmin($admin);

        return DB::transaction(function () use ($order, $admin, $approvedAmount, $adminNotes) {
            /** @var MarketerOrder $locked */
            $locked = MarketerOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [MarketerOrder::STATUS_SUBMITTED, MarketerOrder::STATUS_UNDER_REVIEW], true)) {
                throw ValidationException::withMessages(['order' => 'این سفارش قابل تأیید نیست.']);
            }

            $amount = $approvedAmount !== null && $approvedAmount !== ''
                ? (string) $approvedAmount
                : $locked->commissionBaseAmount();

            if (bccomp($amount, '0', 2) <= 0) {
                throw ValidationException::withMessages([
                    'approved_amount' => 'مبلغ فروش تأییدشده باید بزرگ‌تر از صفر باشد.',
                ]);
            }

            $from = $locked->status;
            $locked->update([
                'status' => MarketerOrder::STATUS_APPROVED,
                'approved_amount' => $amount,
                'admin_notes' => $adminNotes,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'approved_at' => now(),
                'status_reason' => null,
            ]);

            $this->orders->recordEvent($locked, $from, MarketerOrder::STATUS_APPROVED, $admin, 'تأیید فروش', [
                'approved_amount' => $amount,
            ]);

            $this->commissions->creditForApprovedOrder($locked->fresh(), $admin);

            ActivityLogger::log('marketer.order_approve', 'تأیید سفارش بازاریاب', 'marketer', $locked, [
                'approved_amount' => $amount,
            ]);

            UserNotification::query()->create([
                'user_id' => $locked->marketer_user_id,
                'title' => 'تأیید فروش',
                'message' => 'سفارش '.$locked->order_number.' تأیید و پورسانت ثبت شد.',
                'type' => 'marketer_order',
                'is_read' => false,
            ]);

            return $locked->fresh(['commission']);
        });
    }

    public function cancel(MarketerOrder $order, User $actor, string $reason): MarketerOrder
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'دلیل لغو الزامی است.']);
        }

        if (! $actor->isAdmin() && (int) $order->marketer_user_id === (int) $actor->id) {
            if ($order->status !== MarketerOrder::STATUS_DRAFT) {
                throw ValidationException::withMessages(['order' => 'فقط پیش‌نویس توسط بازاریاب قابل لغو است.']);
            }
        } elseif (! $actor->isAdmin()) {
            abort(403);
        }

        return $this->transition($order, MarketerOrder::STATUS_CANCELLED, $actor, $reason, [
            MarketerOrder::STATUS_DRAFT,
            MarketerOrder::STATUS_SUBMITTED,
            MarketerOrder::STATUS_UNDER_REVIEW,
            MarketerOrder::STATUS_REJECTED,
        ]);
    }

    /**
     * @param  list<string>|null  $allowedFrom
     */
    private function transition(
        MarketerOrder $order,
        string $to,
        User $actor,
        ?string $reason,
        ?array $allowedFrom = null,
    ): MarketerOrder {
        return DB::transaction(function () use ($order, $to, $actor, $reason, $allowedFrom) {
            /** @var MarketerOrder $locked */
            $locked = MarketerOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($allowedFrom && ! in_array($locked->status, $allowedFrom, true)) {
                throw ValidationException::withMessages(['order' => 'انتقال وضعیت مجاز نیست.']);
            }

            $from = $locked->status;
            $locked->update([
                'status' => $to,
                'status_reason' => $reason,
                'reviewed_by' => $actor->isAdmin() ? $actor->id : $locked->reviewed_by,
                'reviewed_at' => $actor->isAdmin() ? now() : $locked->reviewed_at,
            ]);

            $this->orders->recordEvent($locked, $from, $to, $actor, $reason);

            return $locked->fresh();
        });
    }

    private function assertAdmin(User $user): void
    {
        if (! $user->isAdmin()) {
            abort(403);
        }
    }
}

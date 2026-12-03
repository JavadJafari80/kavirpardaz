<?php

namespace Packages\Marketing\Services;

use Packages\Customers\Models\Customer;
use Packages\Marketing\Models\MarketerCommission;
use Packages\Marketing\Models\MarketerOrder;
use Packages\Marketing\Models\MarketerPayoutRequest;
use App\Models\User;
use App\Services\Wallet\WalletService;

class MarketerDashboardService
{
    public function __construct(private WalletService $wallets) {}

    /**
     * @return array<string, int|string>
     */
    public function forMarketer(User $marketer): array
    {
        $customers = Customer::query()->where('marketer_user_id', $marketer->id);
        $orders = MarketerOrder::query()->where('marketer_user_id', $marketer->id);

        $approvedSales = (clone $orders)->where('status', MarketerOrder::STATUS_APPROVED)->sum('approved_amount');
        $pendingCommission = MarketerCommission::query()
            ->where('marketer_user_id', $marketer->id)
            ->where('status', MarketerCommission::STATUS_CREDITED)
            ->sum('commission_amount');
        $paidOut = MarketerPayoutRequest::query()
            ->where('marketer_user_id', $marketer->id)
            ->where('status', MarketerPayoutRequest::STATUS_PAID)
            ->sum('paid_amount');

        return [
            'customers_total' => (clone $customers)->count(),
            'customers_new' => (clone $customers)->where('created_at', '>=', now()->subDays(30))->count(),
            'customers_negotiating' => (clone $customers)->where('negotiation_status', Customer::NEGOTIATION_IN_PROGRESS)->count(),
            'orders_total' => (clone $orders)->count(),
            'orders_pending_review' => (clone $orders)->whereIn('status', [
                MarketerOrder::STATUS_SUBMITTED,
                MarketerOrder::STATUS_UNDER_REVIEW,
            ])->count(),
            'orders_approved' => (clone $orders)->where('status', MarketerOrder::STATUS_APPROVED)->count(),
            'sales_approved_total' => (string) $approvedSales,
            'commission_credited' => (string) $pendingCommission,
            'wallet_available' => $this->wallets->availableBalance($marketer),
            'payouts_paid_total' => (string) $paidOut,
            'payouts_pending' => MarketerPayoutRequest::query()
                ->where('marketer_user_id', $marketer->id)
                ->whereIn('status', [MarketerPayoutRequest::STATUS_PENDING, MarketerPayoutRequest::STATUS_APPROVED])
                ->count(),
        ];
    }

    /**
     * @return array<string, int|string>
     */
    public function forAdmin(): array
    {
        return [
            'marketers_approved' => \Packages\Marketing\Models\MarketerProfile::query()->where('status', 'approved')->count(),
            'marketers_pending' => \Packages\Marketing\Models\MarketerProfile::query()->where('status', 'pending')->count(),
            'customers_total' => Customer::query()->whereNotNull('marketer_user_id')->count(),
            'orders_total' => MarketerOrder::query()->count(),
            'orders_approved' => MarketerOrder::query()->where('status', MarketerOrder::STATUS_APPROVED)->count(),
            'sales_total' => (string) MarketerOrder::query()->where('status', MarketerOrder::STATUS_APPROVED)->sum('approved_amount'),
            'commissions_total' => (string) MarketerCommission::query()->where('status', MarketerCommission::STATUS_CREDITED)->sum('commission_amount'),
            'payouts_paid_total' => (string) MarketerPayoutRequest::query()->where('status', MarketerPayoutRequest::STATUS_PAID)->sum('paid_amount'),
            'payouts_pending' => MarketerPayoutRequest::query()->where('status', MarketerPayoutRequest::STATUS_PENDING)->count(),
        ];
    }
}

<?php

namespace Packages\Account\Http\Livewire;

use App\Helpers\FormatHelper;
use Packages\Consultation\Models\ConsultationReservation;
use App\Models\Payment;
use App\Services\Account\AccountService;
use App\Services\Wallet\WalletService;
use Livewire\Attributes\Title;

class Dashboard extends AccountPage
{
    #[Title('داشبورد | پنل کاربری')]
    public function render()
    {
        $user = auth()->user();
        $service = app(AccountService::class);

        $ordersQuery = $service->ordersQueryFor($user);
        $reservationsQuery = $service->reservationsQueryFor($user);
        $paymentsQuery = $service->paymentsQueryFor($user);

        $stats = [
            'orders' => (clone $ordersQuery)->count(),
            'consultations' => (clone $reservationsQuery)->count(),
            'payments' => (clone $paymentsQuery)->where('status', 'success')->count(),
            'upcoming' => (clone $reservationsQuery)
                ->where('status', ConsultationReservation::STATUS_CONFIRMED)
                ->where('starts_at', '>=', now())
                ->count(),
        ];

        $recentOrders = (clone $ordersQuery)
            ->with(['items', 'payments'])
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        $upcomingSessions = (clone $reservationsQuery)
            ->with(['topics', 'meetingType'])
            ->whereIn('status', [ConsultationReservation::STATUS_CONFIRMED, ConsultationReservation::STATUS_PENDING_PAYMENT])
            ->orderBy('starts_at')
            ->limit(3)
            ->get();

        $recentPayments = (clone $paymentsQuery)
            ->with('order')
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        $wallet = app(WalletService::class)->getOrCreateFor($user);

        return view('livewire.account.dashboard', [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'upcomingSessions' => $upcomingSessions,
            'recentPayments' => $recentPayments,
            'wallet' => $wallet,
            'userName' => trim($user->name.' '.($user->last_name ?? '')),
        ]);
    }
}

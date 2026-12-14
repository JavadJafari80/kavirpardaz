<?php

namespace Packages\Education\Services;

use Illuminate\Support\Facades\DB;
use Packages\Education\Models\Chapter;
use Packages\Education\Models\Course;
use Packages\Education\Models\Entitlement;
use Packages\Education\Models\Module;
use Packages\Education\Models\Video;
use Packages\Education\Models\WatchHistory;
use Packages\Education\Support\EducationSource;
use Packages\Sales\Models\Order;

class EducationReportService
{
    public function dashboard(): array
    {
        $paid = Order::query()
            ->where('source', Order::SOURCE_EDUCATION)
            ->where('payment_status', Order::PAYMENT_PAID);

        return [
            'courses' => Course::query()->count(),
            'modules' => Module::query()->count(),
            'chapters' => Chapter::query()->count(),
            'videos' => Video::query()->count(),
            'sales' => (clone $paid)->count(),
            'revenue' => (string) ((clone $paid)->sum('total_amount') ?: 0),
            'today' => (string) ((clone $paid)->whereDate('paid_at', today())->sum('total_amount') ?: 0),
            'month' => (string) ((clone $paid)->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('total_amount') ?: 0),
            'learners' => (int) Entitlement::query()->active()->distinct()->count('user_id'),
            'top_videos' => WatchHistory::query()
                ->select('video_id', DB::raw('count(*) as views'))
                ->groupBy('video_id')
                ->orderByDesc('views')
                ->with('video:id,title')
                ->limit(5)
                ->get(),
            'top_courses' => Entitlement::query()
                ->select('subject_id', DB::raw('count(*) as sales'))
                ->where('subject_type', 'course')
                ->where('source', EducationSource::COURSE_PURCHASE)
                ->groupBy('subject_id')
                ->orderByDesc('sales')
                ->limit(5)
                ->get(),
            'recent_orders' => Order::query()
                ->where('source', Order::SOURCE_EDUCATION)
                ->latest('id')
                ->limit(8)
                ->get(['id', 'order_number', 'buyer_name', 'total_amount', 'payment_status', 'created_at', 'snapshot']),
        ];
    }

    public function salesQuery(?string $from, ?string $to, ?string $status, ?int $userId)
    {
        return Order::query()
            ->where('source', Order::SOURCE_EDUCATION)
            ->when($from, fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->when($status, fn ($query) => $query->where('payment_status', $status))
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->latest('id');
    }

    public function softwareGrantsQuery(?string $from, ?string $to, ?int $userId)
    {
        return Entitlement::query()
            ->with('user:id,name,phone')
            ->where('source', EducationSource::SOFTWARE_PURCHASE)
            ->when($from, fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->latest('id');
    }
}

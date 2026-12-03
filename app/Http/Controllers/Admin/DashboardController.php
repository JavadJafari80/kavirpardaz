<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\FormatHelper;
use App\Http\Controllers\Controller;
use Packages\Customers\Models\Customer;
use Packages\Customers\Models\Lead;
use Packages\Sales\Models\Order;
use Packages\Sales\Models\OrderItem;
use App\Models\Payment;
use Packages\Sales\Models\Quote;
use Packages\Store\Models\StoreOrder;
use Packages\Store\Models\StoreOrderItem;
use Packages\Store\Models\StorePayment;
use Packages\Store\Models\StoreProduct;
use Packages\Store\Models\StoreProductReview;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * بازه‌های مجاز نمودار روند فروش
     */
    private const RANGES = [
        '30d' => 30,
        '3m' => 3,
        '6m' => 6,
    ];

    public function index()
    {
        $user = auth()->user();
        $range = request('range', '6m');
        $range = array_key_exists($range, self::RANGES) ? $range : '6m';

        // ---------------- خوشامدگویی ----------------
        $today = now();
        $todayOrdersCount = Order::whereDate('created_at', $today->toDateString())->count();
        $todayStoreOrdersCount = StoreOrder::whereDate('created_at', $today->toDateString())->count();
        $dueFollowUps = Lead::dueFollowUp()->count();
        $failedPayments = Payment::where('status', Payment::STATUS_FAILED)->count();
        $lowStockCount = $this->lowStockQuery()->count();

        // ---------------- کارت‌های آماری نرم‌افزار ----------------
        $metrics = [
            'orders' => $this->ordersMetric(),
            'netSales' => $this->netSalesMetric(),
            'receivables' => $this->receivablesMetric(),
            'conversion' => $this->conversionMetric(),
        ];

        // ---------------- کارت‌های آماری سخت‌افزار ----------------
        $storeMetrics = $this->storeMetrics();

        // ---------------- نمودار روند فروش ----------------
        $chart = $this->salesChart($range);
        $storeChart = $this->storeSalesChart($range);

        // ---------------- نیازمند اقدام ----------------
        $actionItems = $this->actionItems();

        // ---------------- سفارش‌های اخیر ----------------
        $recentOrders = $this->recentOrders();
        $recentStoreOrders = $this->recentStoreOrders();

        // ---------------- سیگنال‌های مشتری ----------------
        $customerSignals = $this->customerSignals();

        // ---------------- ترکیب درآمد محصولات ----------------
        $revenueMix = $this->revenueMix();
        $storeRevenueMix = $this->storeRevenueMix();
        $lowStockProducts = $this->lowStockProducts();

        return view('admin.dashboard', [
            'greeting' => [
                'hour' => (int) $today->format('G'),
                'date' => FormatHelper::faDateLong($today),
                'todayOrders' => FormatHelper::faNum($todayOrdersCount),
                'todayStoreOrders' => FormatHelper::faNum($todayStoreOrdersCount),
                'dueFollowUps' => FormatHelper::faNum($dueFollowUps),
                'failedPayments' => FormatHelper::faNum($failedPayments),
                'lowStock' => FormatHelper::faNum($lowStockCount),
            ],
            'metrics' => $metrics,
            'storeMetrics' => $storeMetrics,
            'chart' => $chart,
            'storeChart' => $storeChart,
            'range' => $range,
            'ranges' => [
                '30d' => '۳۰ روز',
                '3m' => '۳ ماه',
                '6m' => '۶ ماه',
            ],
            'actionItems' => $actionItems,
            'recentOrders' => $recentOrders,
            'recentStoreOrders' => $recentStoreOrders,
            'customerSignals' => $customerSignals,
            'revenueMix' => $revenueMix,
            'storeRevenueMix' => $storeRevenueMix,
            'lowStockProducts' => $lowStockProducts,
        ]);
    }

    /**
     * کارت ۱: سفارش‌های این ماه (ماه جلالی) + اسپارک‌لاین ۸ هفته اخیر
     */
    private function ordersMetric(): array
    {
        $monthStart = FormatHelper::jalaliMonthStart();
        $monthEnd = FormatHelper::jalaliMonthEnd();
        $prevStart = FormatHelper::jalaliMonthStartBack(1);

        $current = Order::whereBetween('created_at', [$monthStart, $monthEnd])->count();
        $previous = Order::whereBetween('created_at', [$prevStart, $monthStart->copy()->subSecond()])->count();

        $spark = [];
        for ($i = 7; $i >= 0; $i--) {
            $from = now()->copy()->subWeeks($i + 1)->startOfDay();
            $to = now()->copy()->subWeeks($i)->endOfDay();
            $spark[] = Order::whereBetween('created_at', [$from, $to])->count();
        }

        return [
            'value' => $current,
            'previous' => $previous,
            'delta' => $this->deltaPercent($current, $previous),
            'spark' => $spark,
        ];
    }

    /**
     * کارت ۲: فروش خالص این ماه (سفارش‌های پرداخت‌شده) + اسپارک‌لاین هفتگی
     */
    private function netSalesMetric(): array
    {
        $monthStart = FormatHelper::jalaliMonthStart();
        $monthEnd = FormatHelper::jalaliMonthEnd();
        $prevStart = FormatHelper::jalaliMonthStartBack(1);

        $paidSales = fn (Carbon $from, Carbon $to) => (float) Order::where('payment_status', Order::PAYMENT_PAID)
            ->whereBetween('created_at', [$from, $to])
            ->sum('total_amount');

        $current = $paidSales($monthStart, $monthEnd);
        $previous = $paidSales($prevStart, $monthStart->copy()->subSecond());

        $spark = [];
        for ($i = 7; $i >= 0; $i--) {
            $spark[] = (int) $paidSales(now()->copy()->subWeeks($i + 1)->startOfDay(), now()->copy()->subWeeks($i)->endOfDay());
        }

        return [
            'value' => $current,
            'previous' => $previous,
            'delta' => $this->deltaPercent($current, $previous),
            'spark' => $spark,
        ];
    }

    /**
     * کارت ۳: مطالبات باز (سفارش‌های تسویه‌نشده)
     */
    private function receivablesMetric(): array
    {
        $base = fn (Carbon $from, Carbon $to) => (float) Order::whereNotIn('payment_status', [Order::PAYMENT_PAID, Order::PAYMENT_REFUNDED])
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('COALESCE(SUM(CASE WHEN total_amount > paid_amount THEN total_amount - paid_amount ELSE 0 END), 0) as total')
            ->value('total');

        // مطالبات سفارش‌های ثبت‌شده در ماه جاری در برابر ماه قبل
        $monthStart = FormatHelper::jalaliMonthStart();
        $monthEnd = FormatHelper::jalaliMonthEnd();
        $prevStart = FormatHelper::jalaliMonthStartBack(1);

        $current = $base($monthStart, $monthEnd);
        $previous = $base($prevStart, $monthStart->copy()->subSecond());

        $spark = [];
        for ($i = 7; $i >= 0; $i--) {
            $spark[] = (int) $base(now()->copy()->subWeeks($i + 1)->startOfDay(), now()->copy()->subWeeks($i)->endOfDay());
        }

        return [
            'value' => $current,
            'previous' => $previous,
            'delta' => $this->deltaPercent($current, $previous),
            'spark' => $spark,
        ];
    }

    /**
     * کارت ۴: نرخ تبدیل پیش‌فاکتور به فاکتور (۹۰ روز اخیر در برابر دوره قبل)
     */
    private function conversionMetric(): array
    {
        $window = 90;
        $now = now();
        $periodStart = $now->copy()->subDays($window);
        $prevStart = $now->copy()->subDays($window * 2);

        $rate = fn (Carbon $from, Carbon $to) => (function () use ($from, $to) {
            $total = Quote::whereBetween('created_at', [$from, $to])->count();

            if ($total === 0) {
                return 0.0;
            }

            return (Quote::whereBetween('created_at', [$from, $to])
                ->where('status', Quote::STATUS_CONVERTED)->count() / $total) * 100;
        })();

        $current = $rate($periodStart, $now);
        $previous = $rate($prevStart, $periodStart->copy()->subSecond());

        $spark = [];
        for ($i = 7; $i >= 0; $i--) {
            $from = now()->copy()->subWeeks($i + 1)->startOfDay();
            $to = now()->copy()->subWeeks($i)->endOfDay();
            $spark[] = (int) round($rate($from, $to));
        }

        return [
            'value' => $current,
            'previous' => $previous,
            'delta' => $current - $previous,
            'deltaIsPercentPoint' => true,
            'spark' => $spark,
        ];
    }

    /**
     * درصد تغییر نسبت به دوره قبل
     */
    private function deltaPercent(float|int $current, float|int $previous): ?float
    {
        if ((float) $previous === 0.0) {
            return $current > 0 ? 100.0 : null;
        }

        return (($current - $previous) / $previous) * 100;
    }

    /**
     * نمودار روند فروش: فروش خالص پرداخت‌شده + تعداد سفارش‌ها
     */
    private function salesChart(string $range): array
    {
        $steps = [];
        $days = null;

        if ($range === '30d') {
            // گام‌های روزانه
            for ($i = 29; $i >= 0; $i--) {
                $day = now()->copy()->subDays($i);
                $jalali = \Morilog\Jalali\Jalalian::fromCarbon($day);
                $steps[] = [
                    'start' => $day->copy()->startOfDay(),
                    'end' => $day->copy()->endOfDay(),
                    'label' => FormatHelper::faNum($jalali->format('d')).' '.$jalali->format('%B'),
                ];
            }
            $days = 30;
        } else {
            $steps = FormatHelper::jalaliMonthSteps(self::RANGES[$range]);
        }

        $from = $steps[0]['start']->copy()->startOfDay();
        $to = end($steps)['end']->copy()->endOfDay();

        // فروش: مجموع مبلغ سفارش‌های پرداخت‌شده بر اساس paid_at — bucketing در PHP (سازگار با MySQL/SQLite)
        $paidRows = Order::query()
            ->where('payment_status', Order::PAYMENT_PAID)
            ->whereBetween('paid_at', [$from, $to])
            ->get(['paid_at', 'total_amount']);

        $sales = [];
        foreach ($paidRows as $row) {
            $bucket = $days
                ? $row->paid_at?->toDateString()
                : ($row->paid_at?->format('Y-m') ?? '');
            if ($bucket === '') {
                continue;
            }
            $sales[$bucket] = ($sales[$bucket] ?? 0) + (float) $row->total_amount;
        }

        // تعداد سفارش‌ها بر اساس تاریخ ثبت
        $orderRows = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->get(['created_at']);

        $counts = [];
        foreach ($orderRows as $row) {
            $bucket = $days
                ? $row->created_at?->toDateString()
                : ($row->created_at?->format('Y-m') ?? '');
            if ($bucket === '') {
                continue;
            }
            $counts[$bucket] = ($counts[$bucket] ?? 0) + 1;
        }

        $series = [];
        foreach ($steps as $step) {
            $bucket = $days ? $step['start']->toDateString() : $step['start']->format('Y-m');
            $series[] = [
                'label' => $step['label'],
                'sales' => (float) ($sales[$bucket] ?? 0),
                'orders' => (int) ($counts[$bucket] ?? 0),
            ];
        }

        $totalSales = array_sum(array_column($series, 'sales'));
        $totalOrders = array_sum(array_column($series, 'orders'));
        $activeMonths = count(array_filter($series, fn ($point) => $point['sales'] > 0));

        // «تحقق هدف»: میانگین فروش ماه‌های فعال به‌عنوان معیار دوره جاری
        $avg = $activeMonths > 0 ? $totalSales / max($activeMonths, 1) : 0;
        $lastPoint = end($series)['sales'] ?? 0;
        $goalProgress = $avg > 0 ? min(100, round(($lastPoint / $avg) * 100)) : 0;

        return [
            'series' => $series,
            'totalSales' => $totalSales,
            'totalOrders' => $totalOrders,
            'goalProgress' => $goalProgress,
        ];
    }

    /**
     * موارد نیازمند اقدام مدیر — فقط اقلام واقعی با تعداد بیشتر از صفر
     */
    private function actionItems(): array
    {
        $items = [];

        $pendingOrders = Order::where('status', Order::STATUS_PENDING_PAYMENT)->count();
        if ($pendingOrders > 0) {
            $items[] = [
                'title' => 'سفارش‌های در انتظار پرداخت',
                'sub' => 'پس از تسویه وارد فرایند اجرا می‌شوند',
                'count' => $pendingOrders,
                'url' => route('admin.crm.orders'),
                'icon' => 'fas fa-hourglass-half',
                'tone' => 'warning',
            ];
        }

        $failedPayments = Payment::where('status', Payment::STATUS_FAILED)->count();
        if ($failedPayments > 0) {
            $items[] = [
                'title' => 'پرداخت‌های ناموفق',
                'sub' => 'نیازمند پیگیری مالی',
                'count' => $failedPayments,
                'url' => route('admin.crm.payments'),
                'icon' => 'fas fa-circle-xmark',
                'tone' => 'danger',
            ];
        }

        $reviewOrders = Order::where('status', Order::STATUS_PROCESSING)->count();
        if ($reviewOrders > 0) {
            $items[] = [
                'title' => 'سفارش‌های نیازمند بررسی',
                'sub' => 'در جریان اجرا و آماده‌سازی',
                'count' => $reviewOrders,
                'url' => route('admin.crm.orders'),
                'icon' => 'fas fa-clipboard-check',
                'tone' => 'info',
            ];
        }

        $newLeads = Lead::whereIn('status', [Lead::STATUS_NEW, Lead::STATUS_CONTACTED])->count();
        if ($newLeads > 0) {
            $items[] = [
                'title' => 'درخواست‌های مشاوره جدید',
                'sub' => 'در انتظار تماس و پیگیری',
                'count' => $newLeads,
                'url' => route('admin.crm.leads'),
                'icon' => 'fas fa-comments',
                'tone' => 'info',
            ];
        }

        $dueFollowUps = Lead::dueFollowUp()->count();
        if ($dueFollowUps > 0) {
            $items[] = [
                'title' => 'پیگیری‌های عقب‌افتاده',
                'sub' => 'زمان تماس سپری شده است',
                'count' => $dueFollowUps,
                'url' => route('admin.crm.leads'),
                'icon' => 'fas fa-clock-rotate-left',
                'tone' => 'warning',
            ];
        }

        $storePending = StoreOrder::whereIn('status', [
            StoreOrder::STATUS_PENDING_PAYMENT,
            StoreOrder::STATUS_PAYMENT_PROCESSING,
        ])->count();
        if ($storePending > 0) {
            $items[] = [
                'title' => 'سفارش‌های سخت‌افزار در انتظار پرداخت',
                'sub' => 'تسویه سخت‌افزار هنوز کامل نشده',
                'count' => $storePending,
                'url' => route('store.orders'),
                'icon' => 'fas fa-microchip',
                'tone' => 'warning',
            ];
        }

        $storeFailed = StorePayment::where('status', StorePayment::STATUS_FAILED)->count();
        if ($storeFailed > 0) {
            $items[] = [
                'title' => 'پرداخت‌های ناموفق سخت‌افزار',
                'sub' => 'نیازمند پیگیری درگاه فروشگاه',
                'count' => $storeFailed,
                'url' => route('store.orders'),
                'icon' => 'fas fa-circle-xmark',
                'tone' => 'danger',
            ];
        }

        $lowStock = $this->lowStockQuery()->count();
        if ($lowStock > 0) {
            $items[] = [
                'title' => 'محصولات کم‌موجود سخت‌افزار',
                'sub' => 'نیاز به تأمین انبار',
                'count' => $lowStock,
                'url' => route('store.inventory'),
                'icon' => 'fas fa-triangle-exclamation',
                'tone' => 'warning',
            ];
        }

        $pendingReviews = StoreProductReview::where('status', 'pending')->count();
        if ($pendingReviews > 0) {
            $items[] = [
                'title' => 'نظرات در انتظار تأیید',
                'sub' => 'بازخورد خریداران سخت‌افزار',
                'count' => $pendingReviews,
                'url' => route('store.reviews'),
                'icon' => 'fas fa-star',
                'tone' => 'info',
            ];
        }

        return $items;
    }

    /**
     * سفارش‌های اخیر با خلاصه محصول و پیکربندی
     */
    private function recentOrders()
    {
        return Order::query()
            ->with(['customer:id,full_name,company_name,mobile', 'items:order_id,product_name_snapshot,line_total'])
            ->latest()
            ->limit(8)
            ->get();
    }

    /**
     * سیگنال‌های مشتری: جدیدترین مشتریان، درخواست‌ها و پیش‌فاکتورها
     */
    private function customerSignals(): array
    {
        $signals = [];

        Customer::query()
            ->latest()
            ->limit(3)
            ->get()
            ->each(function (Customer $customer) use (&$signals) {
                $signals[] = [
                    'type' => 'customer',
                    'title' => $customer->full_name,
                    'message' => $customer->company_name
                        ? 'مشتری جدید «'.$customer->company_name.'» ثبت شد.'
                        : 'مشتری جدید در سیستم ثبت شد.',
                    'time' => $customer->created_at,
                    'url' => route('admin.crm.customers.show', $customer),
                ];
            });

        Lead::query()
            ->whereIn('status', [Lead::STATUS_NEW, Lead::STATUS_CONTACTED])
            ->latest()
            ->limit(3)
            ->get()
            ->each(function (Lead $lead) use (&$signals) {
                $priority = Lead::PRIORITIES[$lead->priority] ?? 'متوسط';
                $source = Lead::SOURCES[$lead->source] ?? 'ثبت دستی';

                $signals[] = [
                    'type' => 'lead',
                    'title' => $lead->full_name ?: ($lead->company_name ?: 'سرنخ جدید'),
                    'message' => 'سرنخ جدید از «'.$source.'» با اولویت '.$priority.' ثبت شد.',
                    'time' => $lead->created_at,
                    'url' => route('admin.crm.leads'),
                ];
            });

        Quote::query()
            ->latest()
            ->limit(3)
            ->get()
            ->each(function (Quote $quote) use (&$signals) {
                $signals[] = [
                    'type' => 'quote',
                    'title' => $quote->customer_name ?: 'پیش‌فاکتور',
                    'message' => 'پیش‌فاکتور '.$quote->quote_number.' به مبلغ '.FormatHelper::faMoneyCompact($quote->total_amount).' صادر شد.',
                    'time' => $quote->created_at,
                    'url' => route('admin.crm.quotes.show', $quote),
                ];
            });

        return collect($signals)
            ->sortByDesc(fn ($signal) => $signal['time'])
            ->take(5)
            ->values()
            ->all();
    }

    /**
     * ترکیب درآمد محصولات: سپیدار / سپیدار ابری / دشت
     */
    private function revenueMix(): array
    {
        $rows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.payment_status', Order::PAYMENT_PAID)
            ->select(
                'products.calculator_type as calculator_type',
                'products.type as product_type',
                'order_items.product_name_snapshot',
                'order_items.order_id',
                DB::raw('SUM(order_items.line_total) as revenue'),
                DB::raw('COUNT(DISTINCT order_items.order_id) as orders_count')
            )
            ->groupBy('products.calculator_type', 'products.type', 'order_items.product_name_snapshot', 'order_items.order_id')
            ->get();

        $groups = [
            'sepidar' => ['name' => 'سپیدار', 'letter' => 'س', 'revenue' => 0.0, 'orders' => collect()],
            'sepidar-cloud' => ['name' => 'سپیدار ابری', 'letter' => 'س', 'revenue' => 0.0, 'orders' => collect()],
            'dasht' => ['name' => 'دشت', 'letter' => 'د', 'revenue' => 0.0, 'orders' => collect()],
            'other' => ['name' => 'سایر محصولات', 'letter' => '؟', 'revenue' => 0.0, 'orders' => collect()],
        ];

        foreach ($rows as $row) {
            $key = $this->productGroupKey($row->calculator_type, $row->product_type, $row->product_name_snapshot);
            $groups[$key]['revenue'] += (float) $row->revenue;
            $groups[$key]['orders']->push((int) $row->orders_count);
        }

        $total = collect($groups)->sum('revenue');

        $mix = collect($groups)
            ->map(function ($group, $key) use ($total) {
                $ordersCount = $group['orders']->unique()->count();

                return [
                    'key' => $key,
                    'name' => $group['name'],
                    'letter' => $group['letter'],
                    'revenue' => $group['revenue'],
                    'orders' => $ordersCount,
                    'share' => $total > 0 ? round(($group['revenue'] / $total) * 100, 1) : 0,
                ];
            })
            ->filter(fn ($group) => $group['revenue'] > 0 || $group['orders'] > 0)
            ->sortByDesc('revenue')
            ->values()
            ->all();

        return ['total' => $total, 'items' => $mix];
    }

    /**
     * تعیین گروه محصول (سپیدار/ابری/دشت) بر اساس نوع محاسبه یا نام
     */
    private function productGroupKey(?string $calculatorType, ?string $productType, ?string $name): string
    {
        if ($calculatorType === 'cloud') {
            return 'sepidar-cloud';
        }

        if ($calculatorType === 'dasht') {
            return 'dasht';
        }

        if ($calculatorType === 'module') {
            return 'sepidar';
        }

        $name = (string) $name;

        if (mb_stripos($name, 'ابری') !== false) {
            return 'sepidar-cloud';
        }

        if (mb_stripos($name, 'دشت') !== false) {
            return 'dasht';
        }

        return 'sepidar';
    }

    /**
     * کارت‌های آماری سخت‌افزار
     */
    private function storeMetrics(): array
    {
        $monthStart = FormatHelper::jalaliMonthStart();
        $monthEnd = FormatHelper::jalaliMonthEnd();
        $prevStart = FormatHelper::jalaliMonthStartBack(1);
        $prevEnd = $monthStart->copy()->subSecond();

        $ordersCurrent = StoreOrder::whereBetween('created_at', [$monthStart, $monthEnd])->count();
        $ordersPrevious = StoreOrder::whereBetween('created_at', [$prevStart, $prevEnd])->count();

        $paidSales = fn (Carbon $from, Carbon $to) => (float) StoreOrder::where('payment_status', StoreOrder::PAYMENT_PAID)
            ->whereBetween('created_at', [$from, $to])
            ->sum('total_amount');

        $salesCurrent = $paidSales($monthStart, $monthEnd);
        $salesPrevious = $paidSales($prevStart, $prevEnd);

        $pendingCurrent = StoreOrder::whereIn('payment_status', [
            StoreOrder::PAYMENT_UNPAID,
            StoreOrder::PAYMENT_PROCESSING,
        ])->whereBetween('created_at', [$monthStart, $monthEnd])->count();
        $pendingPrevious = StoreOrder::whereIn('payment_status', [
            StoreOrder::PAYMENT_UNPAID,
            StoreOrder::PAYMENT_PROCESSING,
        ])->whereBetween('created_at', [$prevStart, $prevEnd])->count();

        $lowStock = $this->lowStockQuery()->count();
        $published = StoreProduct::where('publish_status', StoreProduct::PUBLISH_PUBLISHED)->count();

        $orderSpark = [];
        $salesSpark = [];
        $pendingSpark = [];
        for ($i = 7; $i >= 0; $i--) {
            $from = now()->copy()->subWeeks($i + 1)->startOfDay();
            $to = now()->copy()->subWeeks($i)->endOfDay();
            $orderSpark[] = StoreOrder::whereBetween('created_at', [$from, $to])->count();
            $salesSpark[] = (int) $paidSales($from, $to);
            $pendingSpark[] = StoreOrder::whereIn('payment_status', [
                StoreOrder::PAYMENT_UNPAID,
                StoreOrder::PAYMENT_PROCESSING,
            ])->whereBetween('created_at', [$from, $to])->count();
        }

        return [
            'orders' => [
                'value' => $ordersCurrent,
                'previous' => $ordersPrevious,
                'delta' => $this->deltaPercent($ordersCurrent, $ordersPrevious),
                'spark' => $orderSpark,
            ],
            'netSales' => [
                'value' => $salesCurrent,
                'previous' => $salesPrevious,
                'delta' => $this->deltaPercent($salesCurrent, $salesPrevious),
                'spark' => $salesSpark,
            ],
            'pending' => [
                'value' => $pendingCurrent,
                'previous' => $pendingPrevious,
                'delta' => $this->deltaPercent($pendingCurrent, $pendingPrevious),
                'spark' => $pendingSpark,
            ],
            'lowStock' => [
                'value' => $lowStock,
                'previous' => $lowStock,
                'delta' => null,
                'spark' => array_fill(0, 8, $lowStock),
                'subtitle' => FormatHelper::faNum($published).' محصول منتشرشده',
            ],
        ];
    }

    /**
     * نمودار روند فروش سخت‌افزار
     */
    private function storeSalesChart(string $range): array
    {
        $steps = [];
        $days = null;

        if ($range === '30d') {
            for ($i = 29; $i >= 0; $i--) {
                $day = now()->copy()->subDays($i);
                $jalali = \Morilog\Jalali\Jalalian::fromCarbon($day);
                $steps[] = [
                    'start' => $day->copy()->startOfDay(),
                    'end' => $day->copy()->endOfDay(),
                    'label' => FormatHelper::faNum($jalali->format('d')).' '.$jalali->format('%B'),
                ];
            }
            $days = 30;
        } else {
            $steps = FormatHelper::jalaliMonthSteps(self::RANGES[$range]);
        }

        $from = $steps[0]['start']->copy()->startOfDay();
        $to = end($steps)['end']->copy()->endOfDay();

        $paidRows = StoreOrder::query()
            ->where('payment_status', StoreOrder::PAYMENT_PAID)
            ->where(function ($q) use ($from, $to) {
                $q->whereBetween('paid_at', [$from, $to])
                    ->orWhere(function ($inner) use ($from, $to) {
                        $inner->whereNull('paid_at')->whereBetween('created_at', [$from, $to]);
                    });
            })
            ->get(['paid_at', 'created_at', 'total_amount']);

        $sales = [];
        foreach ($paidRows as $row) {
            $at = $row->paid_at ?? $row->created_at;
            $bucket = $days
                ? $at?->toDateString()
                : ($at?->format('Y-m') ?? '');
            if ($bucket === '') {
                continue;
            }
            $sales[$bucket] = ($sales[$bucket] ?? 0) + (float) $row->total_amount;
        }

        $orderRows = StoreOrder::query()
            ->whereBetween('created_at', [$from, $to])
            ->get(['created_at']);

        $counts = [];
        foreach ($orderRows as $row) {
            $bucket = $days
                ? $row->created_at?->toDateString()
                : ($row->created_at?->format('Y-m') ?? '');
            if ($bucket === '') {
                continue;
            }
            $counts[$bucket] = ($counts[$bucket] ?? 0) + 1;
        }

        $series = [];
        foreach ($steps as $step) {
            $bucket = $days ? $step['start']->toDateString() : $step['start']->format('Y-m');
            $series[] = [
                'label' => $step['label'],
                'sales' => (float) ($sales[$bucket] ?? 0),
                'orders' => (int) ($counts[$bucket] ?? 0),
            ];
        }

        $totalSales = array_sum(array_column($series, 'sales'));
        $totalOrders = array_sum(array_column($series, 'orders'));
        $activeMonths = count(array_filter($series, fn ($point) => $point['sales'] > 0));
        $avg = $activeMonths > 0 ? $totalSales / max($activeMonths, 1) : 0;
        $lastPoint = end($series)['sales'] ?? 0;
        $goalProgress = $avg > 0 ? min(100, round(($lastPoint / $avg) * 100)) : 0;

        return [
            'series' => $series,
            'totalSales' => $totalSales,
            'totalOrders' => $totalOrders,
            'goalProgress' => $goalProgress,
        ];
    }

    private function recentStoreOrders()
    {
        return StoreOrder::query()
            ->with(['items:id,store_order_id,product_name_snapshot,line_total'])
            ->latest()
            ->limit(8)
            ->get();
    }

    private function lowStockQuery(): Builder
    {
        return StoreProduct::query()
            ->where('manage_stock', true)
            ->whereColumn('stock_qty', '<=', 'low_stock_threshold');
    }

    private function lowStockProducts()
    {
        return $this->lowStockQuery()
            ->with(['brand:id,name', 'primaryImage'])
            ->orderBy('stock_qty')
            ->limit(8)
            ->get(['id', 'brand_id', 'name', 'sku', 'stock_qty', 'low_stock_threshold', 'stock_status', 'slug']);
    }

    /**
     * ترکیب درآمد سخت‌افزار بر اساس برند
     */
    private function storeRevenueMix(): array
    {
        $rows = StoreOrderItem::query()
            ->join('store_orders', 'store_orders.id', '=', 'store_order_items.store_order_id')
            ->leftJoin('store_products', 'store_products.id', '=', 'store_order_items.product_id')
            ->leftJoin('store_brands', 'store_brands.id', '=', 'store_products.brand_id')
            ->where('store_orders.payment_status', StoreOrder::PAYMENT_PAID)
            ->whereNull('store_orders.deleted_at')
            ->select(
                'store_brands.id as brand_id',
                'store_brands.name as brand_name',
                DB::raw('SUM(store_order_items.line_total) as revenue'),
                DB::raw('COUNT(DISTINCT store_order_items.store_order_id) as orders_count')
            )
            ->groupBy('store_brands.id', 'store_brands.name')
            ->orderByDesc('revenue')
            ->get();

        $total = (float) $rows->sum('revenue');

        $items = $rows->map(function ($row) use ($total) {
            $name = $row->brand_name ?: 'بدون برند';

            return [
                'key' => $row->brand_id ? 'brand-'.$row->brand_id : 'none',
                'name' => $name,
                'letter' => mb_substr($name, 0, 1),
                'revenue' => (float) $row->revenue,
                'orders' => (int) $row->orders_count,
                'share' => $total > 0 ? round(((float) $row->revenue / $total) * 100, 1) : 0,
            ];
        })->values()->all();

        return ['total' => $total, 'items' => $items];
    }
}
